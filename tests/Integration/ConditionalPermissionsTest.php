<?php

namespace HosseinHezami\PermissionManager\Tests\Integration;

use HosseinHezami\PermissionManager\Models\Permission;
use HosseinHezami\PermissionManager\Models\PermissionCondition;
use HosseinHezami\PermissionManager\Tests\TestCase;

class ConditionalPermissionsTest extends TestCase
{
    /** @test */
    public function it_allows_when_condition_passes(): void
    {
        $user = $this->createUser();
        $permission = $this->createPermission('posts.update');

        $user->givePermissionTo('posts.update');

        // Create a resource where user is the owner
        $resource = new \stdClass();
        $resource->owner_id = $user->id;

        // Add condition: user.id must equal resource.owner_id
        PermissionCondition::create([
            'permission_id' => $permission->id,
            'conditions' => [
                'field' => 'user.id',
                'operator' => '=',
                'value' => 'resource.owner_id',
            ],
            'name' => 'owner-only',
            'is_active' => true,
        ]);

        $result = $user->canPermission('posts.update', $resource);

        $this->assertTrue($result);
    }

    /** @test */
    public function it_denies_when_condition_fails(): void
    {
        $user = $this->createUser();
        $permission = $this->createPermission('posts.update');

        $user->givePermissionTo('posts.update');

        // Create a resource where user is NOT the owner
        $resource = new \stdClass();
        $resource->owner_id = 999; // Different user

        PermissionCondition::create([
            'permission_id' => $permission->id,
            'conditions' => [
                'field' => 'user.id',
                'operator' => '=',
                'value' => 'resource.owner_id',
            ],
            'name' => 'owner-only',
            'is_active' => true,
        ]);

        $result = $user->canPermission('posts.update', $resource);

        $this->assertFalse($result);
    }

    /** @test */
    public function it_allows_when_no_conditions_exist(): void
    {
        $user = $this->createUser();
        $this->createPermission('posts.update');

        $user->givePermissionTo('posts.update');

        $resource = new \stdClass();
        $resource->owner_id = 999;

        // No conditions attached, should allow
        $result = $user->canPermission('posts.update', $resource);

        $this->assertTrue($result);
    }

    /** @test */
    public function it_ignores_inactive_conditions(): void
    {
        $user = $this->createUser();
        $permission = $this->createPermission('posts.update');

        $user->givePermissionTo('posts.update');

        $resource = new \stdClass();
        $resource->owner_id = 999;

        PermissionCondition::create([
            'permission_id' => $permission->id,
            'conditions' => [
                'field' => 'user.id',
                'operator' => '=',
                'value' => 'resource.owner_id',
            ],
            'name' => 'owner-only',
            'is_active' => false, // Inactive
        ]);

        $result = $user->canPermission('posts.update', $resource);

        $this->assertTrue($result);
    }
}