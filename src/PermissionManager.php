<?php

namespace HosseinHezami\PermissionManager;

use HosseinHezami\PermissionManager\Handlers\PermissionHandler;
use HosseinHezami\PermissionManager\Handlers\RoleHandler;
use HosseinHezami\PermissionManager\Proxies\RoleProxy;
use HosseinHezami\PermissionManager\Proxies\UserProxy;

/**
 * Main PermissionManager class for facade access.
 */
class PermissionManager
{
    /**
     * Get role handler for listing/creating roles.
     *
     * @return RoleHandler
     */
    public function roles(): RoleHandler
    {
        return new RoleHandler();
    }

    /**
     * Get permission handler for listing/creating permissions.
     *
     * @return PermissionHandler
     */
    public function permissions(): PermissionHandler
    {
        return new PermissionHandler();
    }

    /**
     * Get role proxy by slug.
     *
     * @param string $slug
     * @return RoleProxy
     */
    public function role(string $slug): RoleProxy
    {
        return new RoleProxy($slug);
    }

    /**
     * Get user proxy by ID.
     *
     * @param int $userId
     * @return UserProxy
     */
    public function user(int $userId): UserProxy
    {
        return new UserProxy($userId);
    }

    /**
     * Set the current team context.
     *
     * @param mixed $team Team instance, ID, or slug
     * @return $this
     */
    public function setTeam($team): self
    {
        $teamContext = app(\HosseinHezami\PermissionManager\Support\TeamContext::class);

        if ($team instanceof \HosseinHezami\PermissionManager\Models\Team) {
            $teamContext->setTeam($team);
        } elseif (is_numeric($team)) {
            $teamContext->setTeamId((int) $team);
        } else {
            $teamModel = \HosseinHezami\PermissionManager\Models\Team::findBySlug($team);
            if ($teamModel) {
                $teamContext->setTeam($teamModel);
            }
        }

        return $this;
    }

    /**
     * Clear the current team context.
     *
     * @return $this
     */
    public function clearTeam(): self
    {
        app(\HosseinHezami\PermissionManager\Support\TeamContext::class)->clear();

        return $this;
    }

    /**
     * Get the current team context.
     *
     * @return \HosseinHezami\PermissionManager\Support\TeamContext
     */
    public function teamContext(): \HosseinHezami\PermissionManager\Support\TeamContext
    {
        return app(\HosseinHezami\PermissionManager\Support\TeamContext::class);
    }

    /**
     * Check an ability for a user with optional resource context.
     *
     * @param mixed $user
     * @param string $ability
     * @param mixed $resource
     * @return \HosseinHezami\PermissionManager\Authorization\AuthorizationResult
     */
    public function check($user, string $ability, $resource = null)
    {
        return app(\HosseinHezami\PermissionManager\Authorization\AuthorizationManager::class)
            ->check($user, $ability, $resource);
    }

    /**
     * Get a detailed explanation of a permission check.
     *
     * @param mixed $user
     * @param string $ability
     * @param mixed $resource
     * @return array
     */
    public function explain($user, string $ability, $resource = null): array
    {
        $manager = app(\HosseinHezami\PermissionManager\Authorization\AuthorizationManager::class);
        $result = $manager->check($user, $ability, $resource);

        return [
            'allowed' => $result->isAllowed(),
            'ability' => $ability,
            'reason' => $result->getReason(),
            'source' => $result->getSource(),
            'metadata' => $result->getMetadata(),
            'user' => [
                'id' => $user->id,
                'roles' => $user->roles->pluck('slug')->toArray(),
                'direct_permissions' => $user->directPermissions->pluck('route')->toArray(),
            ],
        ];
    }

    /**
     * Get a snapshot of a user's authorization state.
     *
     * @param mixed $user
     * @return \HosseinHezami\PermissionManager\Authorization\PermissionSnapshot
     */
    public function snapshot($user)
    {
        $builder = app(\HosseinHezami\PermissionManager\Support\SnapshotBuilder::class);

        return $builder->build($user);
    }

    /**
     * Get the cache service.
     *
     * @return \HosseinHezami\PermissionManager\Services\CacheService
     */
    public function cache(): \HosseinHezami\PermissionManager\Services\CacheService
    {
        return app(\HosseinHezami\PermissionManager\Services\CacheService::class);
    }

    /**
     * Define a custom ability with a closure (Policy integration).
     *
     * @param string $ability
     * @param \Closure $callback
     * @return $this
     */
    public function define(string $ability, \Closure $callback): self
    {
        app(\HosseinHezami\PermissionManager\Authorization\AuthorizationManager::class)
            ->define($ability, $callback);

        return $this;
    }
}
