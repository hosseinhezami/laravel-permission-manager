<?php

namespace HosseinHezami\PermissionManager\Proxies;

use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Models\PermissionGroup;
use HosseinHezami\PermissionManager\Models\PermissionSet;

/**
 * Proxy for role-specific operations.
 */
class RoleProxy
{
    protected $role;

    /**
     * Constructor.
     */
    public function __construct(string $slug)
    {
        $this->role = Role::findBySlug($slug);
    }

    /**
     * Assign permission(s).
     */
    public function assignPermission($permissions): self
    {
        $this->role->assignPermission($permissions);
        return $this;
    }

    /**
     * Revoke permission(s).
     */
    public function revokePermission($permissions): self
    {
        $this->role->revokePermission($permissions);
        return $this;
    }

    /**
     * Make this role inherit from another role.
     */
    public function inheritFrom($role): self
    {
        $this->role->inheritFrom($role);
        return $this;
    }

    /**
     * Remove inheritance from a role.
     */
    public function removeInheritance($role): self
    {
        $this->role->removeInheritance($role);
        return $this;
    }

    /**
     * Update role.
     */
    public function update(array $parameters): Role
    {
        $this->role->update($parameters);
        return $this->role;
    }

    /**
     * Delete role.
     */
    public function delete(): bool
    {
        return $this->role->delete();
    }

    /**
     * Get the underlying role model.
     */
    public function getRole(): Role
    {
        return $this->role;
    }

    /**
     * Assign a permission set to this role.
     */
    public function assignPermissionSet($set): self
    {
        $permissionSet = is_string($set) ? PermissionSet::findBySlug($set) : $set;
        
        if ($permissionSet) {
            $permissionRoutes = $permissionSet->permissions->pluck('route');
            $this->role->assignPermission($permissionRoutes);
        }
        
        return $this;
    }

    /**
     * Revoke a permission set from this role.
     */
    public function revokePermissionSet($set): self
    {
        $permissionSet = is_string($set) ? PermissionSet::findBySlug($set) : $set;
        
        if ($permissionSet) {
            $permissionRoutes = $permissionSet->permissions->pluck('route');
            $this->role->revokePermission($permissionRoutes);
        }
        
        return $this;
    }
}