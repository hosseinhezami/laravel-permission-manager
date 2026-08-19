<?php

namespace HosseinHezami\PermissionManager\Testing;

use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Models\Permission;

/**
 * Trait for testing permission-related functionality.
 * Use this trait in your test classes to get helper methods.
 */
trait InteractsWithPermissions
{
    /**
     * Create a user with the given roles.
     *
     * @param array $roles Role slugs
     * @param array $attributes Additional user attributes
     * @return mixed
     */
    protected function createUserWithRoles(array $roles = [], array $attributes = [])
    {
        $userModel = config('permission-manager.models.user');
        $user = $userModel::create(array_merge([
            'name' => 'Test User',
            'email' => 'test_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ], $attributes));

        foreach ($roles as $role) {
            $user->assignRole($role);
        }

        return $user;
    }

    /**
     * Create a role with the given permissions.
     *
     * @param string $slug Role slug
     * @param array $permissions Permission routes
     * @param array $attributes Additional role attributes
     * @return Role
     */
    protected function createRoleWithPermissions(string $slug, array $permissions = [], array $attributes = []): Role
    {
        $role = Role::create(array_merge([
            'name' => ucfirst($slug),
            'slug' => $slug,
        ], $attributes));

        foreach ($permissions as $permission) {
            $this->ensurePermissionExists($permission);
        }

        $role->assignPermission($permissions);

        return $role;
    }

    /**
     * Create a permission if it doesn't exist.
     *
     * @param string $route Permission route
     * @param array $attributes Additional permission attributes
     * @return Permission
     */
    protected function ensurePermissionExists(string $route, array $attributes = []): Permission
    {
        $existing = Permission::where('route', $route)->first();

        if ($existing) {
            return $existing;
        }

        return Permission::create(array_merge([
            'route' => $route,
            'guard_name' => config('auth.defaults.guard', 'web'),
        ], $attributes));
    }

    /**
     * Act as a user with the given roles.
     *
     * @param array $roles Role slugs
     * @param array $attributes Additional user attributes
     * @return mixed
     */
    protected function actingAsRole(array $roles = [], array $attributes = [])
    {
        $user = $this->createUserWithRoles($roles, $attributes);

        $this->actingAs($user);

        return $user;
    }

    /**
     * Act as a user with the given permissions.
     *
     * @param array $permissions Permission routes
     * @param array $attributes Additional user attributes
     * @return mixed
     */
    protected function actingAsWithPermissions(array $permissions = [], array $attributes = [])
    {
        $userModel = config('permission-manager.models.user');
        $user = $userModel::create(array_merge([
            'name' => 'Test User',
            'email' => 'test_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ], $attributes));

        foreach ($permissions as $permission) {
            $this->ensurePermissionExists($permission);
            $user->givePermissionTo($permission);
        }

        $this->actingAs($user);

        return $user;
    }

    /**
     * Grant a permission to a user.
     *
     * @param mixed $user
     * @param string $permission
     * @return void
     */
    protected function grantPermission($user, string $permission): void
    {
        $this->ensurePermissionExists($permission);
        $user->givePermissionTo($permission);
    }

    /**
     * Deny a permission to a user.
     *
     * @param mixed $user
     * @param string $permission
     * @return void
     */
    protected function denyPermission($user, string $permission): void
    {
        $this->ensurePermissionExists($permission);
        $user->denyPermissionTo($permission);
    }

    /**
     * Clear all permission cache.
     *
     * @return void
     */
    protected function clearPermissionCache(): void
    {
        $cacheService = app(\HosseinHezami\PermissionManager\Services\CacheService::class);
        $cacheService->flushAll();
    }
}