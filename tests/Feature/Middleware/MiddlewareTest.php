<?php

namespace HosseinHezami\PermissionManager\Tests\Feature\Middleware;

use Illuminate\Support\Facades\Route;
use HosseinHezami\PermissionManager\Tests\TestCase;
use HosseinHezami\PermissionManager\Tests\User;

class MiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Define test routes
        Route::middleware('pm:permission:users.edit')->get('/users/edit', function () {
            return 'success';
        });

        Route::middleware('pm:permission:any:users.edit|users.view')->get('/users/any', function () {
            return 'success';
        });

        Route::middleware('pm:permission:all:users.edit|users.view')->get('/users/all', function () {
            return 'success';
        });

        Route::middleware('pm:permission:not:users.delete')->get('/users/not-delete', function () {
            return 'success';
        });

        Route::middleware('pm:role:admin')->get('/admin', function () {
            return 'success';
        });

        Route::middleware('pm:role:any:admin|manager')->get('/admin-or-manager', function () {
            return 'success';
        });
    }

    /** @test */
    public function it_blocks_unauthenticated_users(): void
    {
        $response = $this->get('/users/edit');

        $response->assertStatus(403);
    }

    /** @test */
    public function it_blocks_users_without_permission(): void
    {
        $user = $this->createUser();
        $this->createPermission('users.edit');

        $response = $this->actingAs($user)->get('/users/edit');

        $response->assertStatus(403);
    }

    /** @test */
    public function it_allows_users_with_permission(): void
    {
        $user = $this->createUser();
        $this->createPermission('users.edit');
        $user->givePermissionTo('users.edit');

        $response = $this->actingAs($user)->get('/users/edit');

        $response->assertStatus(200);
    }

    /** @test */
    public function it_allows_any_permission(): void
    {
        $user = $this->createUser();
        $this->createPermission('users.edit');
        $this->createPermission('users.view');
        $user->givePermissionTo('users.view');
        
        $user->forgetCachedPermissions();
        
        $this->assertTrue($user->hasAnyPermission(['users.edit', 'users.view']));

        $response = $this->actingAs($user)->get('/users/any');
        $response->assertStatus(200);
    }

    /** @test */
    public function it_requires_all_permissions(): void
    {
        $user = $this->createUser();
        $this->createPermission('users.edit');
        $this->createPermission('users.view');
        $user->givePermissionTo('users.edit'); // Only one, not both

        $response = $this->actingAs($user)->get('/users/all');

        $response->assertStatus(403);
    }

    /** @test */
    public function it_allows_when_all_permissions_present(): void
    {
        $user = $this->createUser();
        $this->createPermission('users.edit');
        $this->createPermission('users.view');
        $user->givePermissionTo(['users.edit', 'users.view']);

        $response = $this->actingAs($user)->get('/users/all');

        $response->assertStatus(200);
    }

    /** @test */
    public function it_blocks_not_permission(): void
    {
        $user = $this->createUser();
        $this->createPermission('users.delete');
        $user->givePermissionTo('users.delete');

        $response = $this->actingAs($user)->get('/users/not-delete');

        $response->assertStatus(403);
    }

    /** @test */
    public function it_allows_when_not_permission_absent(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->get('/users/not-delete');

        $response->assertStatus(200);
    }

    /** @test */
    public function it_allows_user_with_role(): void
    {
        $user = $this->createUser();
        $this->createRole('admin');
        $user->assignRole('admin');

        $response = $this->actingAs($user)->get('/admin');

        $response->assertStatus(200);
    }

    /** @test */
    public function it_blocks_user_without_role(): void
    {
        $user = $this->createUser();
        $this->createRole('admin');

        $response = $this->actingAs($user)->get('/admin');

        $response->assertStatus(403);
    }

    /** @test */
    public function it_allows_any_role(): void
    {
        $user = $this->createUser();
        $this->createRole('admin');
        $this->createRole('manager');
        $user->assignRole('manager');
        
        $user->forgetCachedPermissions();
        
        $this->assertTrue($user->hasAnyRole(['admin', 'manager']));

        $response = $this->actingAs($user)->get('/admin-or-manager');
        $response->assertStatus(200);
    }
}