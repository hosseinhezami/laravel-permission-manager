<?php

namespace HosseinHezami\PermissionManager\Traits;

use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Models\Permission;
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
     * Assign role(s) to user.
     *
     * @param string|array $roles Slugs
     * @return $this
     */
    public function assignRole($roles)
    {
        $roles = is_array($roles) ? $roles : [$roles];
        $roleIds = Role::whereIn('slug', $roles)->pluck('id');
        $this->roles()->syncWithoutDetaching($roleIds);
        $this->forgetCachedPermissions();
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
        $roleIds = Role::whereIn('slug', $roles)->pluck('id');
        $this->roles()->detach($roleIds);
        $this->forgetCachedPermissions();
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
        // If input is a single string, $requireAll parameter is ignored
        if (is_string($permissions)) {
            $userPermissions = $this->getAllPermissions();

            // If wildcards are disabled, perform simple contains check
            if (!config('permission-manager.wildcards')) {
                return $userPermissions->contains($permissions);
            }

            // If wildcards are enabled, check each pattern for matches
            foreach ($userPermissions as $pattern) {
                if ($this->matchesPattern($pattern, $permissions)) {
                    return true;
                }
            }

            return false;
        }

        // If input is an array, process multiple permissions
        $permissions = (array) $permissions;
        
        // Return false for empty permission arrays
        if (empty($permissions)) {
            return false;
        }

        $userPermissions = $this->getAllPermissions();
        $matchedCount = 0;

        // Check each permission in the array
        foreach ($permissions as $permission) {
            $found = false;

            if (!config('permission-manager.wildcards')) {
                // Simple check without wildcard support
                $found = $userPermissions->contains($permission);
            } else {
                // Check with wildcard support
                foreach ($userPermissions as $pattern) {
                    if ($this->matchesPattern($pattern, $permission)) {
                        $found = true;
                        break;
                    }
                }
            }

            if ($found) {
                $matchedCount++;
                
                // If requireAll=false and at least one permission is found, return true immediately
                if (!$requireAll) {
                    return true;
                }
            } else {
                // If requireAll=true and any permission is missing, return false immediately
                if ($requireAll) {
                    return false;
                }
            }
        }

        // If we reach this point:
        // - If requireAll=true: all permissions were found (return true)
        // - If requireAll=false: no permissions were found (return false)
        return $requireAll;
    }

    /**
     * Get all permissions (routes) from user's roles.
     *
     * @return Collection
     */
    public function permissions(): Collection
    {
        return $this->getAllPermissions();
    }

    /**
     * Get cached permissions.
     *
     * @return Collection
     */
    protected function getAllPermissions(): Collection
    {
        return Cache::remember(
            'permission_manager.user_permissions.' . $this->id,
            config('permission-manager.cache_duration') * 60,
            function () {
                return $this->roles->flatMap(function ($role) {
                    return $role->permissions->pluck('route');
                })->unique();
            }
        );
    }

    /**
     * Forget cached permissions.
     *
     * @return void
     */
    public function forgetCachedPermissions(): void
    {
        Cache::forget('permission_manager.user_permissions.' . $this->id);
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
}