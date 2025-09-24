<?php

namespace HosseinHezami\PermissionManager\Proxies;

use HosseinHezami\PermissionManager\Models\Role;

/**
 * Proxy for role-specific operations.
 */
class RoleProxy
{
    protected $role;

    public function __construct(string $slug)
    {
        $this->role = Role::findBySlug($slug);
    }

    /**
     * Assign permission(s).
     *
     * @param string|array $params Routes
     * @return Role
     */
    public function assignPermission($params): Role
    {
        $this->role->assignPermission($params);
        return $this->role;
    }

    /**
     * Revoke permission(s).
     *
     * @param string|array $params Routes
     * @return Role
     */
    public function revokePermission($params): Role
    {
        $this->role->revokePermission($params);
        return $this->role;
    }

    /**
     * Update role.
     *
     * @param array $params ['name?', 'description?']
     * @return Role
     */
    public function update(array $params): Role
    {
        $this->role->update($params);
        return $this->role;
    }

    /**
     * Delete role.
     *
     * @return bool
     */
    public function delete(): bool
    {
        return $this->role->delete();
    }
}