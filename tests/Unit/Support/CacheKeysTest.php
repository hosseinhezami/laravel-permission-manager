<?php

namespace HosseinHezami\PermissionManager\Tests\Unit\Support;

use HosseinHezami\PermissionManager\Support\CacheKeys;
use HosseinHezami\PermissionManager\Tests\TestCase;

class CacheKeysTest extends TestCase
{
    /** @test */
    public function it_generates_user_permissions_key(): void
    {
        $key = CacheKeys::userPermissions(42);

        $this->assertStringContainsString('42', $key);
        $this->assertStringContainsString('permissions', $key);
    }

    /** @test */
    public function it_generates_role_permissions_key(): void
    {
        $key = CacheKeys::rolePermissions(7);

        $this->assertStringContainsString('7', $key);
        $this->assertStringContainsString('role', $key);
    }

    /** @test */
    public function it_generates_user_tag(): void
    {
        $tag = CacheKeys::userTag(42);

        $this->assertStringContainsString('42', $tag);
        $this->assertStringContainsString('user', $tag);
    }

    /** @test */
    public function it_generates_global_tag(): void
    {
        $tag = CacheKeys::globalTag();

        $this->assertStringContainsString('global', $tag);
    }

    /** @test */
    public function it_generates_permissions_list_key(): void
    {
        $key = CacheKeys::permissionsList();

        $this->assertStringContainsString('permissions', $key);
        $this->assertStringContainsString('list', $key);
    }
}