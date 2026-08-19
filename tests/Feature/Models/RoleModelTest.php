<?php

namespace HosseinHezami\PermissionManager\Tests\Feature\Models;

use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Exceptions\RoleAlreadyExistsException;
use HosseinHezami\PermissionManager\Exceptions\RoleDoesNotExistException;
use HosseinHezami\PermissionManager\Exceptions\CyclicRoleInheritanceException;
use HosseinHezami\PermissionManager\Tests\TestCase;

class RoleModelTest extends TestCase
{
    /** @test */
    public function it_can_create_role(): void
    {
        $role = Role::create([
            'name' => 'Administrator',
            'slug' => 'admin',
        ]);

        $this->assertDatabaseHas('roles', ['slug' => 'admin']);
    }

    /** @test */
    public function it_throws_exception_for_duplicate_role(): void
    {
        $this->expectException(\HosseinHezami\PermissionManager\Exceptions\RoleAlreadyExists::class);

        Role::create(['name' => 'Admin', 'slug' => 'admin']);
        Role::create(['name' => 'Admin 2', 'slug' => 'admin']);
    }

    /** @test */
    public function it_finds_role_by_slug(): void
    {
        Role::create(['name' => 'Admin', 'slug' => 'admin']);

        $role = Role::findBySlug('admin');

        $this->assertEquals('admin', $role->slug);
    }

    /** @test */
    public function it_throws_exception_for_nonexistent_role(): void
    {
        $this->expectException(\HosseinHezami\PermissionManager\Exceptions\RoleDoesNotExist::class);

        Role::findBySlug('nonexistent');
    }

    /** @test */
    public function it_can_assign_permission_to_role(): void
    {
        $role = $this->createRole('admin');
        $this->createPermission('users.edit');

        $role->assignPermission('users.edit');

        $this->assertTrue($role->hasPermissionTo('users.edit'));
    }

    /** @test */
    public function it_can_revoke_permission_from_role(): void
    {
        $role = $this->createRole('admin');
        $this->createPermission('users.edit');
        $role->assignPermission('users.edit');

        $role->revokePermission('users.edit');

        $this->assertFalse($role->hasPermissionTo('users.edit'));
    }

    /** @test */
    public function it_can_inherit_from_another_role(): void
    {
        $parent = $this->createRole('editor');
        $child = $this->createRole('manager');

        $this->createPermission('posts.edit');
        $parent->assignPermission('posts.edit');

        $child->inheritFrom('editor');

        $this->assertTrue($child->hasPermissionTo('posts.edit'));
    }

    /** @test */
    public function it_prevents_cyclic_inheritance(): void
    {
        $this->expectException(CyclicRoleInheritanceException::class);

        $roleA = $this->createRole('role-a');
        $roleB = $this->createRole('role-b');

        $roleA->inheritFrom('role-b');
        $roleB->inheritFrom('role-a'); // This should throw
    }

    /** @test */
    public function it_prevents_self_inheritance(): void
    {
        $this->expectException(CyclicRoleInheritanceException::class);

        $role = $this->createRole('admin');
        $role->inheritFrom('admin');
    }

    /** @test */
    public function it_can_remove_inheritance(): void
    {
        $parent = $this->createRole('editor');
        $child = $this->createRole('manager');

        $this->createPermission('posts.edit');
        $parent->assignPermission('posts.edit');

        $child->inheritFrom('editor');
        $child->removeInheritance('editor');

        $this->assertFalse($child->hasPermissionTo('posts.edit'));
    }

    /** @test */
    public function it_scopes_by_guard(): void
    {
        Role::create(['name' => 'Web Admin', 'slug' => 'web-admin', 'guard_name' => 'web']);
        Role::create(['name' => 'API Admin', 'slug' => 'api-admin', 'guard_name' => 'api']);

        $webRoles = Role::forGuard('web')->get();
        $apiRoles = Role::forGuard('api')->get();

        $this->assertCount(1, $webRoles);
        $this->assertCount(1, $apiRoles);
        $this->assertEquals('web-admin', $webRoles->first()->slug);
    }
}