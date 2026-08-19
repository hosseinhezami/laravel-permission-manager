<?php

namespace HosseinHezami\PermissionManager\Proxies;

use HosseinHezami\PermissionManager\Models\Role;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Proxy for user-specific operations.
 */
class UserProxy
{
    protected $user;

    public function __construct(int $userId)
    {
        $userModel = config('permission-manager.models.user');
        $this->user = $userModel::findOrfail($userId);
    }

    /**
     * Assign role(s).
     *
     * @param string|array $params Slugs
     * @return mixed User
     */
    public function assignRole($params)
    {
        return $this->user->assignRole($params);
    }

    /**
     * Revoke role(s).
     *
     * @param string|array $params Slugs
     * @return mixed User
     */
    public function revokeRole($params)
    {
        return $this->user->revokeRole($params);
    }

    /**
     * Get user's roles.
     *
     * @return Collection
     */
    public function roles(): Collection
    {
        return $this->user->roles;
    }

    /**
     * Get user's permissions.
     *
     * @return Collection
     */
    public function permissions(): Collection
    {
        return $this->user->permissions();
    }

    /**
     * Check if user has role.
     *
     * @param string|array $params Slug(s)
     * @return bool
     */
    public function hasRole($params): bool
    {
        return $this->user->hasRole($params);
    }

    /**
     * Check if user has permission.
     *
     * @param string $params Route
     * @return bool
     */
    public function hasPermission($params): bool
    {
        return $this->user->hasPermissionTo($params);
    }

    /**
     * Give a direct permission to the user.
     *
     * @param string|array $permission Route(s)
     * @param string $effect 'allow' or 'deny'
     * @param mixed $expiresAt Carbon instance or timestamp
     * @return mixed User
     */
    public function givePermissionTo($permission, string $effect = 'allow', $expiresAt = null)
    {
        return $this->user->givePermissionTo($permission, $effect, $expiresAt);
    }

    /**
     * Deny a permission directly to the user.
     *
     * @param string|array $permission Route(s)
     * @return mixed User
     */
    public function denyPermissionTo($permission)
    {
        return $this->user->denyPermissionTo($permission);
    }

    /**
     * Revoke a direct permission from the user.
     *
     * @param string|array $permission Route(s)
     * @return mixed User
     */
    public function revokePermissionTo($permission)
    {
        return $this->user->revokePermissionTo($permission);
    }

    /**
     * Check if the user has a direct permission.
     *
     * @param string $ability Route
     * @return bool
     */
    public function hasDirectPermission(string $ability): bool
    {
        return $this->user->hasDirectPermission($ability);
    }
}