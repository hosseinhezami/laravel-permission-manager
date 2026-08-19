<?php

namespace HosseinHezami\PermissionManager\Traits;

use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Models\Permission;
use HosseinHezami\PermissionManager\Models\UserPermission;
use HosseinHezami\PermissionManager\Authorization\AuthorizationManager;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Trait for User model to handle roles and permissions.
 */
trait PermissionTrait
{
    /**
     * Get the user's roles.
     *
     * @return BelongsToMany
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            config('permission-manager.models.role'),
            config('permission-manager.tables.user_roles'),
            'user_id',
            'role_id'
        );
    }

    /**
     * Get the direct permissions associated with the user.
     *
     * @return BelongsToMany
     */
    public function directPermissions(): BelongsToMany
    {
        return $this->belongsToMany(
            config('permission-manager.models.permission'),
            config('permission-manager.tables.user_permissions', 'user_permissions'),
            'user_id',
            'permission_id'
        )->withPivot('effect', 'expires_at')->withTimestamps();
    }

    /**
     * Assign role(s) to user.
     *
     * @param string|array $roles Slugs
     * @return $this
     */
    public function assignRole($roles)
    {
        $roles = is_array($roles) ? $roles : [$roles];
        $roleIds = \HosseinHezami\PermissionManager\Models\Role::whereIn('slug', $roles)->pluck('id');
        
        $this->roles()->syncWithoutDetaching($roleIds);
        $this->forgetCachedPermissions();
        
        // Dispatch events for each role
        foreach ($roles as $roleSlug) {
            event(new \HosseinHezami\PermissionManager\Events\RoleAssigned($this, $roleSlug));
        }
        
        return $this;
    }

    /**
     * Revoke role(s) from user.
     *
     * @param string|array $roles Slugs
     * @return $this
     */
    public function revokeRole($roles)
    {
        $roles = is_array($roles) ? $roles : [$roles];
        $roleIds = \HosseinHezami\PermissionManager\Models\Role::whereIn('slug', $roles)->pluck('id');
        
        $this->roles()->detach($roleIds);
        $this->forgetCachedPermissions();
        
        // Dispatch events
        foreach ($roles as $roleSlug) {
            event(new \HosseinHezami\PermissionManager\Events\RoleRevoked($this, $roleSlug));
        }
        
        return $this;
    }

    /**
     * Check if user has role(s).
     *
     * @param string|array $role Slug(s)
     * @return bool
     */
    public function hasRole($role): bool
    {
        $roles = is_array($role) ? $role : [$role];
        return $this->roles()->whereIn('slug', $roles)->exists();
    }
    
    /**
     * Give a direct permission to the user.
     */
    public function givePermissionTo($permission, string $effect = 'allow', $expiresAt = null)
    {
        $permissions = is_array($permission) ? $permission : [$permission];
        $permissionIds = Permission::whereIn('route', $permissions)->pluck('id');

        $pivotData = [
            'effect' => $effect,
            'expires_at' => $expiresAt,
        ];

        foreach ($permissionIds as $permissionId) {
            $this->directPermissions()->syncWithoutDetaching([
                $permissionId => $pivotData,
            ]);
            
            $this->directPermissions()->updateExistingPivot($permissionId, $pivotData);
        }
        
        $this->load('directPermissions');
        $this->forgetCachedPermissions();

        return $this;
    }

    /**
     * Deny a permission directly to the user.
     *
     * @param string|array $permission Route(s)
     * @return $this
     */
    public function denyPermissionTo($permission)
    {
        return $this->givePermissionTo($permission, 'deny');
    }

    /**
     * Revoke a direct permission from the user.
     *
     * @param string|array $permission Route(s)
     * @return $this
     */
    public function revokePermissionTo($permission)
    {
        $permissions = is_array($permission) ? $permission : [$permission];
        $permissionIds = Permission::whereIn('route', $permissions)->pluck('id');

        $this->directPermissions()->detach($permissionIds);
        $this->forgetCachedPermissions();

        return $this;
    }

    /**
     * Check if the user has a direct permission.
     *
     * @param string $ability Route
     * @return bool
     */
    public function hasDirectPermission(string $ability): bool
    {
        $directPermissions = $this->getAllPermissions(true); // Only direct

        if (!config('permission-manager.wildcards')) {
            return $directPermissions->contains($ability);
        }

        foreach ($directPermissions as $pattern) {
            if ($this->matchesPattern($pattern, $ability)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the user is a super admin.
     *
     * @return bool
     */
    public function isSuperAdmin(): bool
    {
        $superAdminRole = config('permission-manager.super_admin.role_slug', 'super-admin');
        return $this->hasRole($superAdminRole);
    }

    /**
     * Check if the user has the specified permission(s)
     * 
     * This method checks if the user has the given permission(s). It supports both
     * single string permissions and arrays of permissions. When checking multiple
     * permissions, you can specify whether all permissions are required or just one.
     *
     * @param string|array $permissions The permission(s) to check. Can be a single 
     *                                 permission string or an array of permissions.
     * @param bool $requireAll Whether all permissions must be present when checking
     *                        multiple permissions. Ignored for single string permissions.
     *                        - true: All permissions must be present (AND logic)
     *                        - false: At least one permission must be present (OR logic)
     * 
     * @return bool
     * - For single permission: true if the user has the permission, false otherwise
     * - For multiple permissions with $requireAll=true: true only if user has ALL permissions
     * - For multiple permissions with $requireAll=false: true if user has AT LEAST ONE permission
     */
    public function hasPermissionTo(string|array $permissions, bool $requireAll = true): bool
    {
        // Use the new AuthorizationManager for single permission checks
        if (is_string($permissions)) {
            return app(AuthorizationManager::class)->check($this, $permissions)->isAllowed();
        }

        // For array of permissions, maintain backward compatibility with original logic
        $permissions = (array) $permissions;
        
        if (empty($permissions)) {
            return false;
        }

        $matchedCount = 0;

        foreach ($permissions as $permission) {
            $result = app(AuthorizationManager::class)->check($this, $permission);
            
            if ($result->isAllowed()) {
                $matchedCount++;
                
                if (!$requireAll) {
                    return true;
                }
            } else {
                if ($requireAll) {
                    return false;
                }
            }
        }

        return $requireAll;
    }

    /**
     * Get all permissions (routes) from user's roles and direct permissions.
     *
     * @param bool $directOnly If true, only return direct permissions
     * @return Collection
     */
    public function permissions(bool $directOnly = false): Collection
    {
        return $this->getAllPermissions($directOnly);
    }
    
    /**
     * Get cached permissions.
     *
     * @param bool $directOnly If true, only return direct permissions
     * @return Collection
     */
    protected function getAllPermissions(bool $directOnly = false): Collection
    {
        $userId = $this->id;
        $suffix = $directOnly ? '.direct' : '.all';
        $cacheKey = 'permission_manager.user_permissions.' . $userId . $suffix;
        $ttl = (int) config('permission-manager.cache_duration', 60) * 60;

        // Check cache first
        $cached = cache()->get($cacheKey);
        if ($cached !== null) {
            return $cached instanceof Collection ? $cached : collect($cached);
        }

        $permissions = collect();

        // Add role permissions
        if (!$directOnly) {
            if (!$this->relationLoaded('roles')) {
                $this->load('roles.permissions');
            }
            foreach ($this->roles as $role) {
                $rolePermissions = $role->getAllPermissions();
                $permissions = $permissions->merge($rolePermissions);
            }
        }

        // Add direct permissions
        if (!$this->relationLoaded('directPermissions')) {
            $this->load('directPermissions');
        }

        foreach ($this->directPermissions as $directPermission) {
            // Check expiry
            $expiresAt = $directPermission->pivot->expires_at ?? null;
            if ($expiresAt !== null && now()->greaterThan($expiresAt)) {
                continue;
            }

            // Check effect
            $effect = $directPermission->pivot->effect ?? 'allow';
            if ($effect === 'allow') {
                $permissions->push($directPermission->route);
            }
        }

        $result = $permissions->unique()->values();

        if ($ttl > 0) {
            cache()->put($cacheKey, $result, $ttl);
        }

        return $result;
    }

    /**
     * Forget cached permissions for this user.
     *
     * @return void
     */
    public function forgetCachedPermissions(): void
    {
        $cacheService = app(\HosseinHezami\PermissionManager\Services\CacheService::class);
        $cacheService->flushUser($this->id);
        
        // Also clear the legacy keys for backward compatibility
        cache()->forget('permission_manager.user_permissions.' . $this->id . '.all');
        cache()->forget('permission_manager.user_permissions.' . $this->id . '.direct');
    }

    /**
     * Get a snapshot of the user's authorization state.
     *
     * @return \HosseinHezami\PermissionManager\Authorization\PermissionSnapshot
     */
    public function getPermissionSnapshot()
    {
        $builder = app(\HosseinHezami\PermissionManager\Support\SnapshotBuilder::class);

        return $builder->build($this);
    }

    /**
     * Match route against pattern with wildcard support.
     *
     * @param string $pattern
     * @param string $route
     * @return bool
     */
    protected function matchesPattern(string $pattern, string $route): bool
    {
        if ($pattern === $route) {
            return true;
        }

        // Convert pattern to regex: * -> .*, . -> \.
        $regex = str_replace(['.', '*'], ['\.', '.*'], $pattern);
        return (bool) preg_match('/^' . $regex . '$/', $route);
    }

    /**
     * Get the teams that the user belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function teams(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            config('permission-manager.models.team', \HosseinHezami\PermissionManager\Models\Team::class),
            config('permission-manager.tables.team_user', 'team_user'),
            'user_id',
            'team_id'
        )->withTimestamps();
    }

    /**
     * Attach the user to a team.
     *
     * @param mixed $team Team instance, ID, or slug
     * @return $this
     */
    public function joinTeam($team)
    {
        $teamModel = $this->resolveTeam($team);

        if (!$this->teams->contains($teamModel->id)) {
            $this->teams()->attach($teamModel->id);
            $this->load('teams');
        }

        return $this;
    }

    /**
     * Detach the user from a team.
     *
     * @param mixed $team Team instance, ID, or slug
     * @return $this
     */
    public function leaveTeam($team)
    {
        $teamModel = $this->resolveTeam($team);

        $this->teams()->detach($teamModel->id);
        $this->load('teams');
        $this->forgetCachedPermissions();

        return $this;
    }

    /**
     * Check if the user belongs to a team.
     *
     * @param mixed $team Team instance, ID, or slug
     * @return bool
     */
    public function belongsToTeam($team): bool
    {
        $teamModel = $this->resolveTeam($team);

        return $this->teams->contains($teamModel->id);
    }

    /**
     * Assign a role to the user within a specific team.
     *
     * @param string|array $roles Role slug(s)
     * @param mixed $team Team instance, ID, or slug
     * @return $this
     */
    public function assignRoleForTeam($roles, $team)
    {
        $teamModel = $this->resolveTeam($team);
        $roles = is_array($roles) ? $roles : [$roles];
        $roleIds = \HosseinHezami\PermissionManager\Models\Role::whereIn('slug', $roles)->pluck('id');

        foreach ($roleIds as $roleId) {
            $this->roles()->syncWithoutDetaching([
                $roleId => ['team_id' => $teamModel->id],
            ]);
        }

        $this->forgetCachedPermissions();

        return $this;
    }

    /**
     * Revoke a role from the user within a specific team.
     *
     * @param string|array $roles Role slug(s)
     * @param mixed $team Team instance, ID, or slug
     * @return $this
     */
    public function revokeRoleForTeam($roles, $team)
    {
        $teamModel = $this->resolveTeam($team);
        $roles = is_array($roles) ? $roles : [$roles];
        $roleIds = \HosseinHezami\PermissionManager\Models\Role::whereIn('slug', $roles)->pluck('id');

        $this->roles()
            ->whereIn('roles.id', $roleIds)
            ->wherePivot('team_id', $teamModel->id)
            ->detach();

        $this->forgetCachedPermissions();

        return $this;
    }

    /**
     * Check if the user has a role within a specific team.
     *
     * @param string $role Role slug
     * @param mixed $team Team instance, ID, or slug
     * @return bool
     */
    public function hasRoleForTeam(string $role, $team): bool
    {
        $teamModel = $this->resolveTeam($team);

        return $this->roles()
            ->where('roles.slug', $role)
            ->wherePivot('team_id', $teamModel->id)
            ->exists();
    }

    /**
     * Resolve a team from various input types.
     *
     * @param mixed $team
     * @return \HosseinHezami\PermissionManager\Models\Team
     */
    protected function resolveTeam($team)
    {
        $teamModel = config('permission-manager.models.team', \HosseinHezami\PermissionManager\Models\Team::class);

        if ($team instanceof \HosseinHezami\PermissionManager\Models\Team) {
            return $team;
        }

        if (is_numeric($team)) {
            return $teamModel::findOrFail($team);
        }

        return $teamModel::where('slug', $team)->firstOrFail();
    }

    /**
     * Check if the user can perform an ability, optionally against a resource.
     * This integrates with the contextual authorization engine (ABAC).
     *
     * @param string $ability The permission/ability to check
     * @param mixed $resource Optional resource for contextual checks
     * @return bool
     */
    public function canPermission(string $ability, $resource = null): bool
    {
        return app(\HosseinHezami\PermissionManager\Authorization\AuthorizationManager::class)
            ->check($this, $ability, $resource)
            ->isAllowed();
    }

    /**
     * Get the full authorization result for an ability.
     * Useful for debugging and auditing.
     *
     * @param string $ability
     * @param mixed $resource
     * @return \HosseinHezami\PermissionManager\Authorization\AuthorizationResult
     */
    public function authorizePermission(string $ability, $resource = null)
    {
        return app(\HosseinHezami\PermissionManager\Authorization\AuthorizationManager::class)
            ->check($this, $ability, $resource);
    }

    /**
     * Check if the user has any of the given roles.
     *
     * @param string|array $roles
     * @return bool
     */
    public function hasAnyRole($roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];

        // Load roles if not already loaded
        if (!$this->relationLoaded('roles')) {
            $this->load('roles');
        }

        $userRoleSlugs = $this->roles->pluck('slug')->toArray();

        foreach ($roles as $role) {
            if (in_array($role, $userRoleSlugs)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the user has all of the given roles.
     *
     * @param string|array $roles
     * @return bool
     */
    public function hasAllRoles($roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];

        if (empty($roles)) {
            return false;
        }

        // Load roles if not already loaded
        if (!$this->relationLoaded('roles')) {
            $this->load('roles');
        }

        $userRoleSlugs = $this->roles->pluck('slug')->toArray();

        foreach ($roles as $role) {
            if (!in_array($role, $userRoleSlugs)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if the user has any of the given permissions.
     *
     * @param string|array $permissions
     * @return bool
     */
    public function hasAnyPermission($permissions): bool
    {
        $permissions = is_array($permissions) ? $permissions : [$permissions];

        foreach ($permissions as $permission) {
            if ($this->hasPermissionTo($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the user has all of the given permissions.
     *
     * @param string|array $permissions
     * @return bool
     */
    public function hasAllPermissions($permissions): bool
    {
        $permissions = is_array($permissions) ? $permissions : [$permissions];

        if (empty($permissions)) {
            return false;
        }

        foreach ($permissions as $permission) {
            if (!$this->hasPermissionTo($permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if the user does NOT have the given permission.
     *
     * @param string $permission
     * @return bool
     */
    public function lacksPermissionTo(string $permission): bool
    {
        return !$this->hasPermissionTo($permission);
    }

    /**
     * Check if the user does NOT have the given role.
     *
     * @param string $role
     * @return bool
     */
    public function lacksRole(string $role): bool
    {
        return !$this->hasRole($role);
    }

    /**
     * Authorize an ability and throw exception if denied.
     * Integrates with Laravel's authorization system.
     *
     * @param string $ability
     * @param mixed $arguments
     * @return bool
     * @throws \HosseinHezami\PermissionManager\Exceptions\UnauthorizedException
     */
    public function authorizeAbility(string $ability, $arguments = null): bool
    {
        $result = app(\HosseinHezami\PermissionManager\Authorization\AuthorizationManager::class)
            ->authorize($this, $ability, $arguments);

        return $result->isAllowed();
    }
}