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
        $this->user = $userModel::findOrFail($userId);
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
}