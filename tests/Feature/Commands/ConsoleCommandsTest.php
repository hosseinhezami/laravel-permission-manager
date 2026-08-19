<?php

namespace HosseinHezami\PermissionManager\Tests\Feature\Commands;

use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Models\Permission;
use HosseinHezami\PermissionManager\Tests\TestCase;

class ConsoleCommandsTest extends TestCase
{
    /** @test */
    public function it_can_create_role_via_command(): void
    {
        $this->artisan('role:create', ['slug' => 'admin', 'name' => 'Administrator'])
            ->assertExitCode(0);

        $this->assertDatabaseHas('roles', ['slug' => 'admin']);
    }

    /** @test */
    public function it_can_list_roles_via_command(): void
    {
        $this->createRole('admin');

        $this->artisan('roles:list')
            ->assertExitCode(0);
    }

    /** @test */
    public function it_can_delete_role_via_command(): void
    {
        $this->createRole('admin');

        $this->artisan('role:delete', ['slug' => 'admin'])
            ->assertExitCode(0);

        $this->assertDatabaseMissing('roles', ['slug' => 'admin']);
    }

    /** @test */
    public function it_can_create_permission_via_command(): void
    {
        $this->artisan('permission:create', [
            'routes' => ['users.edit'],
        ])->assertExitCode(0);

        $this->assertDatabaseHas('permissions', ['route' => 'users.edit']);
    }

    /** @test */
    public function it_can_delete_permission_via_command(): void
    {
        $this->createPermission('users.edit');
        
        $this->artisan('permission:delete', [
            'routes' => ['users.edit'],
        ])->assertExitCode(0);

        $this->assertDatabaseMissing('permissions', ['route' => 'users.edit']);
    }

    /** @test */
    public function it_can_assign_permission_to_role_via_command(): void
    {
        $this->createRole('admin');
        $this->createPermission('users.edit');
        
        $this->artisan('role:assign-permission', [
            'roleSlug' => 'admin',
            'permissions' => ['users.edit'],
        ])->assertExitCode(0);

        $role = Role::findBySlug('admin');
        $this->assertTrue($role->hasPermissionTo('users.edit'));
    }

    /** @test */
    public function it_can_check_permission_via_command(): void
    {
        $user = $this->createUser();
        $this->createPermission('users.edit');
        $user->givePermissionTo('users.edit');

        $this->artisan('permission:check', ['userId' => $user->id, 'ability' => 'users.edit'])
            ->assertExitCode(0);
    }

    /** @test */
    public function it_can_run_doctor_command(): void
    {
        $this->artisan('permission:doctor')
            ->assertExitCode(0);
    }

    /** @test */
    public function it_can_generate_resource_permissions(): void
    {
        $this->artisan('permission:generate-resource', ['resource' => 'posts'])
            ->assertExitCode(0);

        $this->assertDatabaseHas('permissions', ['route' => 'posts.view']);
        $this->assertDatabaseHas('permissions', ['route' => 'posts.create']);
        $this->assertDatabaseHas('permissions', ['route' => 'posts.update']);
        $this->assertDatabaseHas('permissions', ['route' => 'posts.delete']);
    }

    /** @test */
    public function it_can_clear_cache_via_command(): void
    {
        $this->artisan('permission:cache:clear')
            ->assertExitCode(0);
    }

    /** @test */
    public function it_can_prune_expired_permissions(): void
    {
        $user = $this->createUser();
        $permission = $this->createPermission('temp.access');

        // Assign with past expiration
        $user->givePermissionTo('temp.access', 'allow', now()->subDay());

        $this->artisan('permission:prune', ['--days' => 0])
            ->assertExitCode(0);
    }
}