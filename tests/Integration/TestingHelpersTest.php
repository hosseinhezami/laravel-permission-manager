<?php

namespace HosseinHezami\PermissionManager\Tests\Integration;

use HosseinHezami\PermissionManager\Testing\InteractsWithPermissions;
use HosseinHezami\PermissionManager\Testing\PermissionAssertions;
use HosseinHezami\PermissionManager\Tests\TestCase;

class TestingHelpersTest extends TestCase
{
    use InteractsWithPermissions;
    use PermissionAssertions;

    /** @test */
    public function it_creates_user_with_roles_helper(): void
    {
        $this->createRoleWithPermissions('admin', ['users.edit', 'users.delete']);

        $user = $this->createUserWithRoles(['admin']);

        $this->assertHasRole($user, 'admin');
        $this->assertHasPermission($user, 'users.edit');
    }

    /** @test */
    public function it_asserts_permission_helpers(): void
    {
        $user = $this->createUser();
        $this->createPermission('users.edit');
        $user->givePermissionTo('users.edit');

        $this->assertHasPermission($user, 'users.edit');
        $this->assertDoesNotHavePermission($user, 'users.delete');
    }

    /** @test */
    public function it_asserts_role_helpers(): void
    {
        $user = $this->createUser();
        $this->createRole('admin');
        $user->assignRole('admin');

        $this->assertHasRole($user, 'admin');
        $this->assertDoesNotHaveRole($user, 'editor');
    }

    /** @test */
    public function it_asserts_super_admin_helpers(): void
    {
        $user = $this->createUser();
        $this->createRole('super-admin');
        $user->assignRole('super-admin');

        $this->assertIsSuperAdmin($user);
    }

    /** @test */
    public function it_acts_as_role_helper(): void
    {
        $this->createRoleWithPermissions('admin', ['users.edit']);

        $user = $this->actingAsRole(['admin']);

        $this->assertAuthenticatedAs($user);
        $this->assertHasPermission($user, 'users.edit');
    }

    /** @test */
    public function it_acts_with_permissions_helper(): void
    {
        $user = $this->actingAsWithPermissions(['users.edit', 'users.view']);

        $this->assertAuthenticatedAs($user);
        $this->assertHasAllPermissions($user, ['users.edit', 'users.view']);
    }

    /** @test */
    public function it_grants_and_denies_permission_helpers(): void
    {
        $user = $this->createUser();

        $this->grantPermission($user, 'users.edit');
        $this->assertHasPermission($user, 'users.edit');

        $this->denyPermission($user, 'users.delete');
        $this->assertDoesNotHavePermission($user, 'users.delete');
    }
}