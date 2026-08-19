<?php

namespace HosseinHezami\PermissionManager\Testing;

use PHPUnit\Framework\Assert as PHPUnit;

/**
 * Custom assertions for permission testing.
 * Use this trait in your test classes.
 */
trait PermissionAssertions
{
    /**
     * Assert that a user has a specific permission.
     *
     * @param mixed $user
     * @param string $permission
     * @return void
     */
    protected function assertHasPermission($user, string $permission): void
    {
        PHPUnit::assertTrue(
            $user->hasPermissionTo($permission),
            "Failed asserting that user has permission '{$permission}'."
        );
    }

    /**
     * Assert that a user does NOT have a specific permission.
     *
     * @param mixed $user
     * @param string $permission
     * @return void
     */
    protected function assertDoesNotHavePermission($user, string $permission): void
    {
        PHPUnit::assertFalse(
            $user->hasPermissionTo($permission),
            "Failed asserting that user does not have permission '{$permission}'."
        );
    }

    /**
     * Assert that a user has a specific role.
     *
     * @param mixed $user
     * @param string $role
     * @return void
     */
    protected function assertHasRole($user, string $role): void
    {
        PHPUnit::assertTrue(
            $user->hasRole($role),
            "Failed asserting that user has role '{$role}'."
        );
    }

    /**
     * Assert that a user does NOT have a specific role.
     *
     * @param mixed $user
     * @param string $role
     * @return void
     */
    protected function assertDoesNotHaveRole($user, string $role): void
    {
        PHPUnit::assertFalse(
            $user->hasRole($role),
            "Failed asserting that user does not have role '{$role}'."
        );
    }

    /**
     * Assert that a user has any of the given permissions.
     *
     * @param mixed $user
     * @param array $permissions
     * @return void
     */
    protected function assertHasAnyPermission($user, array $permissions): void
    {
        PHPUnit::assertTrue(
            $user->hasAnyPermission($permissions),
            "Failed asserting that user has any of the permissions: " . implode(', ', $permissions)
        );
    }

    /**
     * Assert that a user has all of the given permissions.
     *
     * @param mixed $user
     * @param array $permissions
     * @return void
     */
    protected function assertHasAllPermissions($user, array $permissions): void
    {
        PHPUnit::assertTrue(
            $user->hasAllPermissions($permissions),
            "Failed asserting that user has all permissions: " . implode(', ', $permissions)
        );
    }

    /**
     * Assert that a user can perform an ability.
     *
     * @param mixed $user
     * @param string $ability
     * @param mixed $resource
     * @return void
     */
    protected function assertCanPermission($user, string $ability, $resource = null): void
    {
        PHPUnit::assertTrue(
            $user->canPermission($ability, $resource),
            "Failed asserting that user can perform ability '{$ability}'."
        );
    }

    /**
     * Assert that a user cannot perform an ability.
     *
     * @param mixed $user
     * @param string $ability
     * @param mixed $resource
     * @return void
     */
    protected function assertCannotPermission($user, string $ability, $resource = null): void
    {
        PHPUnit::assertFalse(
            $user->canPermission($ability, $resource),
            "Failed asserting that user cannot perform ability '{$ability}'."
        );
    }

    /**
     * Assert that a user is a super admin.
     *
     * @param mixed $user
     * @return void
     */
    protected function assertIsSuperAdmin($user): void
    {
        PHPUnit::assertTrue(
            $user->isSuperAdmin(),
            "Failed asserting that user is a super admin."
        );
    }

    /**
     * Assert that a user is NOT a super admin.
     *
     * @param mixed $user
     * @return void
     */
    protected function assertIsNotSuperAdmin($user): void
    {
        PHPUnit::assertFalse(
            $user->isSuperAdmin(),
            "Failed asserting that user is not a super admin."
        );
    }
}