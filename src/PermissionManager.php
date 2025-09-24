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
}
