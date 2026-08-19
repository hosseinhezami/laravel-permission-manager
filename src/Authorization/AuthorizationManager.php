<?php

namespace HosseinHezami\PermissionManager\Authorization;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use HosseinHezami\PermissionManager\Support\TeamContext;
use HosseinHezami\PermissionManager\Events\AuthorizationDenied;

class AuthorizationManager
{
    protected WildcardMatcher $matcher;
    protected ?ContextResolver $contextResolver;
    protected ?TeamContext $teamContext;

    public function __construct(
        WildcardMatcher $matcher,
        ?ContextResolver $contextResolver = null,
        ?TeamContext $teamContext = null
    ) {
        $this->matcher = $matcher;
        $this->contextResolver = $contextResolver;
        $this->teamContext = $teamContext;
    }

    /**
     * Main authorization check engine.
     *
     * @param Authenticatable $user
     * @param string $ability
     * @param mixed $resource Optional resource for contextual checks
     * @return AuthorizationResult
     */
    public function check(Authenticatable $user, string $ability, $resource = null): AuthorizationResult
    {
        // 1. Super Admin Bypass
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return new AuthorizationResult(true, 'super_admin_bypass', 'super_admin');
        }

        $directPermissions = $this->getDirectPermissions($user);
        $rolePermissions = $this->getRolePermissions($user);

        // 2. Explicit User DENY (Highest priority for denial)
        $userDenyResult = $this->checkCollectionForEffect($ability, $directPermissions, 'deny');
        if ($userDenyResult) {
            $result = new AuthorizationResult(false, 'explicit_user_deny', 'direct_permission', $userDenyResult);
            $this->fireDeniedEvent($user, $ability, $result);
            return $result;
        }

        // 3. Role DENY
        $roleDenyResult = $this->checkCollectionForEffect($ability, $rolePermissions, 'deny');
        if ($roleDenyResult) {
            $result = new AuthorizationResult(false, 'explicit_role_deny', 'role_permission', $roleDenyResult);
            $this->fireDeniedEvent($user, $ability, $result);
            return $result;
        }

        // 4. Explicit User ALLOW
        $userAllowResult = $this->checkCollectionForEffect($ability, $directPermissions, 'allow');
        if ($userAllowResult) {
            // Check conditions if any
            if (!$this->passesConditions($userAllowResult, $user, $resource)) {
                $result = new AuthorizationResult(false, 'condition_failed', 'direct_permission', $userAllowResult);
                $this->fireDeniedEvent($user, $ability, $result);
                return $result;
            }
            return new AuthorizationResult(true, 'explicit_user_allow', 'direct_permission', $userAllowResult);
        }

        // 5. Role ALLOW
        $roleAllowResult = $this->checkCollectionForEffect($ability, $rolePermissions, 'allow');
        if ($roleAllowResult) {
            // Check conditions if any
            if (!$this->passesConditions($roleAllowResult, $user, $resource)) {
                $result = new AuthorizationResult(false, 'condition_failed', 'role_permission', $roleAllowResult);
                $this->fireDeniedEvent($user, $ability, $result);
                return $result;
            }
            return new AuthorizationResult(true, 'role_allow', 'role_permission', $roleAllowResult);
        }

        // 6. Final Default DENY
        $result = new AuthorizationResult(false, 'default_deny', 'none');
        $this->fireDeniedEvent($user, $ability, $result);
        return $result;
    }

    /**
     * Check a collection of permissions for a specific effect.
     */
    protected function checkCollectionForEffect(string $ability, $permissions, string $targetEffect): ?array
    {
        foreach ($permissions as $permission) {
            if ($this->matcher->matches($permission->route, $ability)) {
                $effect = $permission->pivot->effect ?? ($permission->effect ?? 'allow');
                if ($effect === $targetEffect) {
                    return [
                        'matched_pattern' => $permission->route,
                        'permission_id' => $permission->id,
                        'permission' => $permission,
                    ];
                }
            }
        }
        return null;
    }

    /**
     * Check if conditions pass for a matched permission.
     */
    protected function passesConditions(array $matchResult, $user, $resource = null): bool
    {
        if ($this->contextResolver === null) {
            return true;
        }

        $permission = $matchResult['permission'] ?? null;

        if ($permission === null || !method_exists($permission, 'hasConditions')) {
            return true;
        }

        if (!$permission->hasConditions()) {
            return true;
        }

        $context = $this->contextResolver->build($user, $resource);
        return $this->contextResolver->evaluateConditions($permission, $context);
    }

    /**
     * Get direct permissions for the user (excluding expired).
     */
    protected function getDirectPermissions(Authenticatable $user)
    {
        if (method_exists($user, 'directPermissions')) {
            $permissions = $user->directPermissions()
                ->where(function ($query) {
                    $query->whereNull('user_permissions.expires_at')
                        ->orWhere('user_permissions.expires_at', '>', now());
                })
                ->get();
                
            return $permissions;
        }
        return collect();
    }

    /**
     * Get user role permissions (including inherited permissions).
     */
    protected function getRolePermissions(Authenticatable $user)
    {
        if (method_exists($user, 'roles')) {
            $roles = $user->roles;

            // Apply team filter if team context is set
            if ($this->teamContext && $this->teamContext->hasTeam()) {
                $roles = $roles->filter(function ($role) {
                    $pivotTeamId = $role->pivot->team_id ?? null;
                    return $pivotTeamId === null || $pivotTeamId === $this->teamContext->getTeamId();
                });
            }

            // Collect all permissions including inherited ones
            $allPermissions = collect();

            foreach ($roles as $role) {
                // Use getAllPermissionModels if available (includes inherited)
                if (method_exists($role, 'getAllPermissionModels')) {
                    $allPermissions = $allPermissions->merge($role->getAllPermissionModels());
                } else {
                    // Fallback to direct permissions only
                    $allPermissions = $allPermissions->merge($role->permissions);
                }
            }

            return $allPermissions->unique('id');
        }
        return collect();
    }

    /**
     * Fire the AuthorizationDenied event.
     */
    protected function fireDeniedEvent($user, string $ability, AuthorizationResult $result): void
    {
        if (config('permission-manager.authorization_logging.enabled', false)) {
            event(new AuthorizationDenied($user, $ability, $result->getReason(), $result->getSource()));
        }
    }

    /**
     * Register Gate::before to integrate with Laravel's native authorization.
     */
    public function registerGate(): void
    {
        Gate::before(function ($user, $ability) {
            if (!$user) return null;

            $result = $this->check($user, $ability);

            if ($result->isAllowed()) {
                return true;
            }

            if (in_array($result->getReason(), ['explicit_user_deny', 'explicit_role_deny'])) {
                return false;
            }

            return null;
        });
    }

    /**
     * The policy resolver instance.
     */
    protected ?PolicyResolver $policyResolver = null;

    /**
     * Set the policy resolver.
     *
     * @param PolicyResolver $resolver
     * @return $this
     */
    public function setPolicyResolver(PolicyResolver $resolver): self
    {
        $this->policyResolver = $resolver;

        return $this;
    }

    /**
     * Define a custom ability with a closure.
     *
     * @param string $ability
     * @param \Closure $callback
     * @return $this
     */
    public function define(string $ability, \Closure $callback): self
    {
        if ($this->policyResolver === null) {
            $this->policyResolver = app(PolicyResolver::class);
        }

        $this->policyResolver->define($ability, $callback);

        return $this;
    }

    /**
     * Check an ability with policy resolution.
     * This method first checks custom policies, then falls back to permission checks.
     *
     * @param Authenticatable $user
     * @param string $ability
     * @param mixed $arguments
     * @return AuthorizationResult
     */
    public function checkWithPolicy(Authenticatable $user, string $ability, $arguments = null): AuthorizationResult
    {
        // 1. Super Admin Bypass
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return new AuthorizationResult(true, 'super_admin_bypass', 'super_admin');
        }

        // 2. Check custom policy/ability first
        if ($this->policyResolver && $this->policyResolver->hasAbility($ability)) {
            $policyResult = $this->policyResolver->evaluate($user, $ability, $arguments ? [$arguments] : []);

            if ($policyResult === true) {
                return new AuthorizationResult(true, 'policy_allow', 'policy');
            }

            if ($policyResult === false) {
                return new AuthorizationResult(false, 'policy_deny', 'policy');
            }
        }

        // 3. Fall back to standard permission check
        return $this->check($user, $ability, $arguments);
    }

    /**
     * Authorize an ability and throw exception if denied.
     *
     * @param Authenticatable $user
     * @param string $ability
     * @param mixed $arguments
     * @return AuthorizationResult
     * @throws \HosseinHezami\PermissionManager\Exceptions\UnauthorizedException
     */
    public function authorize(Authenticatable $user, string $ability, $arguments = null): AuthorizationResult
    {
        $result = $this->checkWithPolicy($user, $ability, $arguments);

        if ($result->isDenied()) {
            throw \HosseinHezami\PermissionManager\Exceptions\UnauthorizedException::forPermissions([$ability]);
        }

        return $result;
    }
}