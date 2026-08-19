<?php

namespace HosseinHezami\PermissionManager\Tests\Feature\Trait;

use HosseinHezami\PermissionManager\Tests\TestCase;
use HosseinHezami\PermissionManager\Tests\User;

class PermissionTraitTest extends TestCase
{
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createUser();
    }

    /** @test */
    public function it_can_assign_role_to_user(): void
    {
        $role = $this->createRole('admin');

        $this->user->assignRole('admin');

        $this->assertTrue($this->user->hasRole('admin'));
    }

    /** @test */
    public function it_can_revoke_role_from_user(): void
    {
        $role = $this->createRole('admin');
        $this->user->assignRole('admin');

        $this->user->revokeRole('admin');

        $this->assertFalse($this->user->hasRole('admin'));
    }

    /** @test */
    public function it_can_assign_multiple_roles(): void
    {
        $this->createRole('admin');
        $this->createRole('editor');

        $this->user->assignRole(['admin', 'editor']);

        $this->assertTrue($this->user->hasRole('admin'));
        $this->assertTrue($this->user->hasRole('editor'));
    }

    /** @test */
    public function it_checks_any_role(): void
    {
        $this->createRole('admin');
        $this->createRole('editor');
        $this->user->assignRole('admin');

        $this->assertTrue($this->user->hasAnyRole(['admin', 'editor']));
        $this->assertFalse($this->user->hasAnyRole(['editor', 'manager']));
    }

    /** @test */
    public function it_checks_all_roles(): void
    {
        $this->createRole('admin');
        $this->createRole('editor');
        $this->user->assignRole(['admin', 'editor']);

        $this->assertTrue($this->user->hasAllRoles(['admin', 'editor']));
        $this->assertFalse($this->user->hasAllRoles(['admin', 'manager']));
    }

    /** @test */
    public function it_checks_permission_through_role(): void
    {
        $role = $this->createRole('admin');
        $permission = $this->createPermission('users.edit');
        $role->assignPermission('users.edit');

        $this->user->assignRole('admin');

        $this->assertTrue($this->user->hasPermissionTo('users.edit'));
    }

    /** @test */
    public function it_denies_permission_without_role(): void
    {
        $this->createPermission('users.edit');

        $this->assertFalse($this->user->hasPermissionTo('users.edit'));
    }

    /** @test */
    public function it_can_give_direct_permission(): void
    {
        $this->createPermission('users.export');

        $this->user->givePermissionTo('users.export');

        $this->assertTrue($this->user->hasPermissionTo('users.export'));
        $this->assertTrue($this->user->hasDirectPermission('users.export'));
    }

    /** @test */
    public function it_can_deny_direct_permission(): void
    {
        $this->createPermission('users.delete');

        $this->user->denyPermissionTo('users.delete');

        $this->assertFalse($this->user->hasPermissionTo('users.delete'));
    }

    /** @test */
    public function it_can_revoke_direct_permission(): void
    {
        $this->createPermission('users.export');
        $this->user->givePermissionTo('users.export');

        $this->user->revokePermissionTo('users.export');

        $this->assertFalse($this->user->hasPermissionTo('users.export'));
    }

    /** @test */
    public function it_checks_any_permission(): void
    {
        $this->createPermission('users.edit');
        $this->createPermission('users.view');
        $this->user->givePermissionTo('users.edit');

        $this->assertTrue($this->user->hasAnyPermission(['users.edit', 'users.view']));
        $this->assertFalse($this->user->hasAnyPermission(['users.view', 'users.delete']));
    }

    /** @test */
    public function it_checks_all_permissions(): void
    {
        $this->createPermission('users.edit');
        $this->createPermission('users.view');
        $this->user->givePermissionTo(['users.edit', 'users.view']);

        $this->assertTrue($this->user->hasAllPermissions(['users.edit', 'users.view']));
        $this->assertFalse($this->user->hasAllPermissions(['users.edit', 'users.delete']));
    }

    /** @test */
    public function it_supports_wildcard_permissions(): void
    {
        $role = $this->createRole('admin');
        $this->createPermission('users.*');
        $role->assignPermission('users.*');

        $this->user->assignRole('admin');

        $this->assertTrue($this->user->hasPermissionTo('users.edit'));
        $this->assertTrue($this->user->hasPermissionTo('users.delete'));
    }

    /** @test */
    public function it_respects_deny_over_allow(): void
    {
        $role = $this->createRole('editor');
        $this->createPermission('posts.*');
        $this->createPermission('posts.delete');
        $role->assignPermission('posts.*');

        $this->user->assignRole('editor');
        $this->user->denyPermissionTo('posts.delete');

        // Wildcard allows posts.* but explicit deny overrides
        $this->assertTrue($this->user->hasPermissionTo('posts.edit'));
        $this->assertFalse($this->user->hasPermissionTo('posts.delete'));
    }

    /** @test */
    public function it_identifies_super_admin(): void
    {
        $superAdminRole = $this->createRole('super-admin');
        $this->user->assignRole('super-admin');

        $this->assertTrue($this->user->isSuperAdmin());
    }

    /** @test */
    public function super_admin_bypasses_all_permissions(): void
    {
        $this->createRole('super-admin');
        $this->user->assignRole('super-admin');

        // Even without any permission assigned, super admin should pass
        $this->assertTrue($this->user->hasPermissionTo('anything.at.all'));
    }

    /** @test */
    public function it_generates_permission_snapshot(): void
    {
        $role = $this->createRole('admin');
        $this->createPermission('users.edit');
        $role->assignPermission('users.edit');
        $this->user->assignRole('admin');

        $snapshot = $this->user->getPermissionSnapshot();

        $this->assertEquals($this->user->id, $snapshot->getUserId());
        $this->assertContains('admin', $snapshot->getRoles()->toArray());
    }

    /** @test */
    public function it_can_join_team(): void
    {
        $team = $this->createTeam('engineering');

        $this->user->joinTeam($team);

        $this->assertTrue($this->user->belongsToTeam($team));
    }

    /** @test */
    public function it_can_leave_team(): void
    {
        $team = $this->createTeam('engineering');
        $this->user->joinTeam($team);

        $this->user->leaveTeam($team);

        $this->assertFalse($this->user->belongsToTeam($team));
    }
}