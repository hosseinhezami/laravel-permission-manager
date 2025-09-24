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
     * Check if user has permission to a route.
     *
     * @param string $permission Route name
     * @return bool
     */
    public function hasPermissionTo(string $permission): bool
    {
        $permissions = $this->getAllPermissions();

        if (!config('permission-manager.wildcards')) {
            return $permissions->contains($permission);
        }

        foreach ($permissions as $pattern) {
            if ($this->matchesPattern($pattern, $permission)) {
                return true;
            }
        }

        return false;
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