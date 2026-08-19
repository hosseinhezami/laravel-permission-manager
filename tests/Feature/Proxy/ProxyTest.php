<?php

namespace HosseinHezami\PermissionManager\Tests\Feature\Proxy;

use HosseinHezami\PermissionManager\PermissionManager;
use HosseinHezami\PermissionManager\Tests\TestCase;

class ProxyTest extends TestCase
{
    /** @test */
    public function it_can_manage_roles_via_facade(): void
    {
        $manager = app(PermissionManager::class);

        $manager->roles()->create(['slug' => 'admin', 'name' => 'Administrator']);

        $this->assertDatabaseHas('roles', ['slug' => 'admin']);
    }

    /** @test */
    public function it_can_manage_permissions_via_facade(): void
    {
        $manager = app(PermissionManager::class);

        $manager->permissions()->create('users.edit');

        $this->assertDatabaseHas('permissions', ['route' => 'users.edit']);
    }

    /** @test */
    public function it_can_assign_permission_via_role_proxy(): void
    {
        $this->createRole('admin');
        $this->createPermission('users.edit');

        $manager = app(PermissionManager::class);
        $manager->role('admin')->assignPermission('users.edit');

        $this->assertDatabaseHas('role_permissions', []);
    }

    /** @test */
    public function it_can_assign_role_via_user_proxy(): void
    {
        $user = $this->createUser();
        $this->createRole('admin');

        $manager = app(PermissionManager::class);
        $manager->user($user->id)->assignRole('admin');

        $this->assertTrue($user->fresh()->hasRole('admin'));
    }

    /** @test */
    public function it_can_check_permission_via_user_proxy(): void
    {
        $user = $this->createUser();
        $this->createPermission('users.edit');
        $user->givePermissionTo('users.edit');

        $manager = app(PermissionManager::class);

        $this->assertTrue($manager->user($user->id)->hasPermission('users.edit'));
    }

    /** @test */
    public function it_can_set_team_context(): void
    {
        $team = $this->createTeam('engineering');

        $manager = app(PermissionManager::class);
        $manager->setTeam($team);

        $this->assertEquals($team->id, $manager->teamContext()->getTeamId());
    }

    /** @test */
    public function it_can_clear_team_context(): void
    {
        $team = $this->createTeam('engineering');

        $manager = app(PermissionManager::class);
        $manager->setTeam($team);
        $manager->clearTeam();

        $this->assertFalse($manager->teamContext()->hasTeam());
    }

    /** @test */
    public function it_can_explain_permission(): void
    {
        $user = $this->createUser();
        $this->createPermission('users.edit');
        $user->givePermissionTo('users.edit');

        $manager = app(PermissionManager::class);
        $explanation = $manager->explain($user, 'users.edit');

        $this->assertIsArray($explanation);
        $this->assertArrayHasKey('allowed', $explanation);
        $this->assertTrue($explanation['allowed']);
    }

    /** @test */
    public function it_can_get_user_snapshot(): void
    {
        $user = $this->createUser();
        $this->createRole('admin');
        $user->assignRole('admin');

        $manager = app(PermissionManager::class);
        $snapshot = $manager->snapshot($user);

        $this->assertEquals($user->id, $snapshot->getUserId());
    }
}