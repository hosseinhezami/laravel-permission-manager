<?php

namespace HosseinHezami\PermissionManager\Tests\Feature\Gate;

use Illuminate\Support\Facades\Gate;
use HosseinHezami\PermissionManager\Tests\TestCase;
use HosseinHezami\PermissionManager\Tests\User;

class GateIntegrationTest extends TestCase
{
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createUser();
    }

    /** @test */
    public function it_integrates_with_laravel_can(): void
    {
        $this->createPermission('users.edit');
        $this->user->givePermissionTo('users.edit');

        $this->assertTrue($this->user->can('users.edit'));
    }

    /** @test */
    public function it_denies_without_permission(): void
    {
        $this->createPermission('users.edit');

        $this->assertFalse($this->user->can('users.edit'));
    }

    /** @test */
    public function it_works_with_gate_allows(): void
    {
        $this->createPermission('users.edit');
        $this->user->givePermissionTo('users.edit');

        $this->actingAs($this->user);

        $this->assertTrue(Gate::allows('users.edit'));
    }

    /** @test */
    public function it_works_with_gate_denies(): void
    {
        $this->createPermission('users.edit');

        $this->actingAs($this->user);

        $this->assertTrue(Gate::denies('users.edit'));
    }

    /** @test */
    public function super_admin_bypasses_gate(): void
    {
        $this->createRole('super-admin');
        $this->user->assignRole('super-admin');

        $this->assertTrue($this->user->can('any.random.permission'));
    }

    /** @test */
    public function explicit_deny_overrides_gate(): void
    {
        $role = $this->createRole('editor');
        $this->createPermission('posts.*');
        $this->createPermission('posts.delete');
        $role->assignPermission('posts.*');

        $this->user->assignRole('editor');
        $this->user->denyPermissionTo('posts.delete');

        $this->assertTrue($this->user->can('posts.edit'));
        $this->assertFalse($this->user->can('posts.delete'));
    }
}