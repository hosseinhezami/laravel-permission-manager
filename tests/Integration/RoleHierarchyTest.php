<?php

namespace HosseinHezami\PermissionManager\Tests\Integration;

use HosseinHezami\PermissionManager\Tests\TestCase;

class RoleHierarchyTest extends TestCase
{
    /** @test */
    public function it_resolves_permissions_through_hierarchy(): void
    {
        // Create hierarchy: super-admin -> admin -> editor
        $editor = $this->createRole('editor');
        $admin = $this->createRole('admin');
        $superAdmin = $this->createRole('super-admin');

        $this->createPermission('posts.edit');
        $this->createPermission('users.manage');
        $this->createPermission('system.config');

        $editor->assignPermission('posts.edit');
        $admin->assignPermission('users.manage');
        $superAdmin->assignPermission('system.config');

        $admin->inheritFrom('editor');
        $superAdmin->inheritFrom('admin');

        $user = $this->createUser();
        $user->assignRole('super-admin');

        // Super admin should have all permissions through hierarchy
        $this->assertTrue($user->hasPermissionTo('posts.edit'));
        $this->assertTrue($user->hasPermissionTo('users.manage'));
        $this->assertTrue($user->hasPermissionTo('system.config'));
    }

    /** @test */
    public function child_role_inherits_parent_permissions(): void
    {
        $parent = $this->createRole('editor');
        $child = $this->createRole('senior-editor');

        $this->createPermission('posts.edit');
        $this->createPermission('posts.publish');

        $parent->assignPermission('posts.edit');
        $child->assignPermission('posts.publish');
        $child->inheritFrom('editor');

        $user = $this->createUser();
        $user->assignRole('senior-editor');

        $this->assertTrue($user->hasPermissionTo('posts.edit'));     // inherited
        $this->assertTrue($user->hasPermissionTo('posts.publish'));   // direct
    }

    /** @test */
    public function it_handles_multi_level_inheritance(): void
    {
        $level1 = $this->createRole('level-1');
        $level2 = $this->createRole('level-2');
        $level3 = $this->createRole('level-3');

        $this->createPermission('perm.level1');
        $this->createPermission('perm.level2');
        $this->createPermission('perm.level3');

        $level1->assignPermission('perm.level1');
        $level2->assignPermission('perm.level2');
        $level3->assignPermission('perm.level3');

        // Build hierarchy: level-3 -> level-2 -> level-1
        $level2->inheritFrom('level-1');
        $level3->inheritFrom('level-2');

        // Clear all role caches
        $level1->forgetCachedPermissions();
        $level2->forgetCachedPermissions();
        $level3->forgetCachedPermissions();

        // Create user and assign level-3
        $user = $this->createUser();
        $user->assignRole('level-3');
        $user->forgetCachedPermissions();

        // Test direct permission
        $this->assertTrue(
            $user->hasPermissionTo('perm.level3'),
            'Should have direct permission from level-3'
        );

        // Test inherited from level-2
        $this->assertTrue(
            $user->hasPermissionTo('perm.level2'),
            'Should inherit perm.level2 from level-2'
        );

        // Test inherited from level-1 through level-2 (multi-level)
        $this->assertTrue(
            $user->hasPermissionTo('perm.level1'),
            'Should inherit perm.level1 from level-1 through level-2'
        );
    }
}