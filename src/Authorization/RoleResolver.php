<?php

namespace HosseinHezami\PermissionManager\Authorization;

use Illuminate\Support\Collection;

class RoleResolver
{
    /**
     * Get all unique permissions for a collection of roles (including inherited).
     */
    public function getRolePermissions(Collection $roles): Collection
    {
        $permissions = collect();
        
        foreach ($roles as $role) {
            // Get direct permissions
            $directPermissions = $role->permissions;
            $permissions = $permissions->merge($directPermissions);
            
            // Get inherited permissions recursively
            $inheritedPermissions = $this->getInheritedPermissions($role);
            $permissions = $permissions->merge($inheritedPermissions);
        }
        
        return $permissions->unique('id');
    }

    /**
     * Get all inherited permissions recursively.
     */
    protected function getInheritedPermissions($role, array &$visited = []): Collection
    {
        // Prevent infinite loops
        if (in_array($role->id, $visited)) {
            return collect();
        }
        
        $visited[] = $role->id;
        $permissions = collect();
        
        foreach ($role->inherits as $inheritedRole) {
            // Get direct permissions of inherited role
            $permissions = $permissions->merge($inheritedRole->permissions);
            
            // Recursively get inherited permissions
            $nestedPermissions = $this->getInheritedPermissions($inheritedRole, $visited);
            $permissions = $permissions->merge($nestedPermissions);
        }
        
        return $permissions->unique('id');
    }

    /**
     * Get all roles including inherited ones.
     */
    public function getAllRoles($role, array &$visited = []): Collection
    {
        if (in_array($role->id, $visited)) {
            return collect();
        }
        
        $visited[] = $role->id;
        $roles = collect([$role]);
        
        foreach ($role->inherits as $inheritedRole) {
            $nestedRoles = $this->getAllRoles($inheritedRole, $visited);
            $roles = $roles->merge($nestedRoles);
        }
        
        return $roles->unique('id');
    }
}