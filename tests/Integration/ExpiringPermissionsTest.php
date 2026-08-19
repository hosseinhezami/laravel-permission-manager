<?php

namespace HosseinHezami\PermissionManager\Tests\Integration;

use HosseinHezami\PermissionManager\Tests\TestCase;

class ExpiringPermissionsTest extends TestCase
{
    /** @test */
    public function it_allows_active_permission(): void
    {
        $user = $this->createUser();
        $this->createPermission('temp.access');

        // Grant with future expiration
        $user->givePermissionTo('temp.access', 'allow', now()->addDay());

        $this->assertTrue($user->hasPermissionTo('temp.access'));
    }

    /** @test */
    public function it_denies_expired_permission(): void
    {
        $user = $this->createUser();
        $this->createPermission('temp.access');

        // Grant with past expiration
        $user->givePermissionTo('temp.access', 'allow', now()->subDay());

        $this->assertFalse($user->hasPermissionTo('temp.access'));
    }

    /** @test */
    public function it_allows_permission_without_expiration(): void
    {
        $user = $this->createUser();
        $this->createPermission('permanent.access');

        $user->givePermissionTo('permanent.access');

        $this->assertTrue($user->hasPermissionTo('permanent.access'));
    }

    /** @test */
    public function it_prunes_expired_permissions(): void
    {
        $user = $this->createUser();
        $this->createPermission('temp.access');

        $user->givePermissionTo('temp.access', 'allow', now()->subDays(5));

        $this->artisan('permission:prune', ['--days' => 1]);

        // After pruning, the permission should be gone
        $this->assertFalse($user->fresh()->hasPermissionTo('temp.access'));
    }
}