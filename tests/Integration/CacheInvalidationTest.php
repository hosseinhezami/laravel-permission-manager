<?php

namespace HosseinHezami\PermissionManager\Tests\Integration;

use HosseinHezami\PermissionManager\Services\CacheService;
use HosseinHezami\PermissionManager\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;
use HosseinHezami\PermissionManager\Tests\TestCase;

class CacheInvalidationTest extends TestCase
{
    /** @test */
    public function it_caches_user_permissions(): void
    {
        $user = $this->createUser();
        $role = $this->createRole('admin');
        $this->createPermission('users.edit');
        $role->assignPermission('users.edit');
        $user->assignRole('admin');
        
        $this->assertTrue($user->hasPermissionTo('users.edit'));
        
        $snapshot = $user->getPermissionSnapshot();
        $this->assertEquals($user->id, $snapshot->getUserId());
    }

    /** @test */
    public function it_invalidates_cache_when_role_changes(): void
    {
        $user = $this->createUser();
        $role = $this->createRole('admin');
        $this->createPermission('users.edit');
        $role->assignPermission('users.edit');
        $user->assignRole('admin');

        // Cache the permissions
        $user->hasPermissionTo('users.edit');

        // Now change the role
        $role->revokePermission('users.edit');

        // Cache should be invalidated for users of this role
        $cacheService = app(CacheService::class);
        $cacheService->invalidateUsersOfRole($role->id);

        // Re-check: permission should now be denied
        $this->assertFalse($user->fresh()->hasPermissionTo('users.edit'));
    }

    /** @test */
    public function it_invalidates_user_cache_on_role_assignment(): void
    {
        $user = $this->createUser();
        $role = $this->createRole('admin');
        $this->createPermission('users.edit');
        $role->assignPermission('users.edit');

        // Assign role (should invalidate cache)
        $user->assignRole('admin');

        $this->assertTrue($user->hasPermissionTo('users.edit'));
    }

    /** @test */
    public function it_flushes_all_cache(): void
    {
        $user = $this->createUser();
        $role = $this->createRole('admin');
        $this->createPermission('users.edit');
        $role->assignPermission('users.edit');
        $user->assignRole('admin');

        $user->hasPermissionTo('users.edit');

        $cacheService = app(CacheService::class);
        $cacheService->flushAll();

        // Should still work after cache flush
        $this->assertTrue($user->fresh()->hasPermissionTo('users.edit'));
    }
}