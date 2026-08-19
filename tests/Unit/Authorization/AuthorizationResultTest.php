<?php

namespace HosseinHezami\PermissionManager\Tests\Unit\Authorization;

use HosseinHezami\PermissionManager\Authorization\AuthorizationResult;
use HosseinHezami\PermissionManager\Tests\TestCase;

class AuthorizationResultTest extends TestCase
{
    /** @test */
    public function it_creates_allowed_result(): void
    {
        $result = new AuthorizationResult(true, 'role_allow', 'role_permission');

        $this->assertTrue($result->isAllowed());
        $this->assertFalse($result->isDenied());
        $this->assertEquals('role_allow', $result->getReason());
        $this->assertEquals('role_permission', $result->getSource());
    }

    /** @test */
    public function it_creates_denied_result(): void
    {
        $result = new AuthorizationResult(false, 'default_deny', 'none');

        $this->assertFalse($result->isAllowed());
        $this->assertTrue($result->isDenied());
        $this->assertEquals('default_deny', $result->getReason());
    }

    /** @test */
    public function it_includes_metadata(): void
    {
        $metadata = ['matched_pattern' => 'users.*', 'permission_id' => 5];
        $result = new AuthorizationResult(true, 'role_allow', 'role_permission', $metadata);

        $this->assertEquals($metadata, $result->getMetadata());
    }

    /** @test */
    public function it_converts_to_array(): void
    {
        $result = new AuthorizationResult(true, 'super_admin_bypass', 'super_admin');
        $array = $result->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('allowed', $array);
        $this->assertArrayHasKey('reason', $array);
        $this->assertArrayHasKey('source', $array);
        $this->assertArrayHasKey('metadata', $array);
        $this->assertTrue($array['allowed']);
    }
}