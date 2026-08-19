<?php

namespace HosseinHezami\PermissionManager\Support;

use HosseinHezami\PermissionManager\Authorization\PermissionSnapshot;

/**
 * Builds a PermissionSnapshot for a user.
 */
class SnapshotBuilder
{
    /**
     * Build a snapshot for the given user.
     *
     * @param mixed $user
     * @return PermissionSnapshot
     */
    public function build($user): PermissionSnapshot
    {
        $roles = collect();
        $inheritedRoles = collect();
        $allow = collect();
        $deny = collect();
        $permissions = collect();

        // Collect direct roles
        if (method_exists($user, 'roles')) {
            $roles = $user->roles;

            // Collect inherited roles and permissions from roles
            foreach ($roles as $role) {
                // Role permissions
                foreach ($role->permissions as $permission) {
                    $permissions->push($permission->route);
                }

                // Inherited roles
                if (method_exists($role, 'inherits')) {
                    foreach ($role->inherits as $inheritedRole) {
                        $inheritedRoles->push($inheritedRole->slug);

                        // Inherited permissions
                        if (method_exists($inheritedRole, 'getAllPermissions')) {
                            $inheritedPermissions = $inheritedRole->getAllPermissions();
                            $permissions = $permissions->merge($inheritedPermissions);
                        }
                    }
                }
            }
        }

        // Collect direct permissions
        if (method_exists($user, 'directPermissions')) {
            foreach ($user->directPermissions as $directPermission) {
                $effect = $directPermission->pivot->effect ?? 'allow';

                if ($effect === 'deny') {
                    $deny->push($directPermission->route);
                } else {
                    $allow->push($directPermission->route);
                }
            }
        }

        $permissions = $permissions->merge($allow)->unique();

        return new PermissionSnapshot([
            'user_id' => $user->id,
            'roles' => $roles->pluck('slug')->toArray(),
            'allow' => $allow->unique()->toArray(),
            'deny' => $deny->unique()->toArray(),
            'inherited_roles' => $inheritedRoles->unique()->toArray(),
            'permissions' => $permissions->toArray(),
            'context' => [],
            'metadata' => [
                'built_at' => now()->toIso8601String(),
            ],
        ]);
    }
}