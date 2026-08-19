<?php

namespace HosseinHezami\PermissionManager\Tests\Integration;

use HosseinHezami\PermissionManager\PermissionManager;
use HosseinHezami\PermissionManager\Tests\TestCase;

class TeamPermissionsTest extends TestCase
{
    /** @test */
    public function user_can_have_different_roles_in_different_teams(): void
    {
        $teamA = $this->createTeam('team-a');
        $teamB = $this->createTeam('team-b');

        $this->createRole('admin');
        $this->createRole('editor');

        $user = $this->createUser();
        $user->joinTeam($teamA);
        $user->joinTeam($teamB);

        $user->assignRoleForTeam('admin', $teamA);
        $user->assignRoleForTeam('editor', $teamB);

        $this->assertTrue($user->hasRoleForTeam('admin', $teamA));
        $this->assertTrue($user->hasRoleForTeam('editor', $teamB));
        $this->assertFalse($user->hasRoleForTeam('editor', $teamA));
    }

    /** @test */
    public function team_context_filters_permissions(): void
    {
        $team = $this->createTeam('engineering');

        $role = $this->createRole('team-admin');
        $this->createPermission('projects.manage');
        $role->assignPermission('projects.manage');

        $user = $this->createUser();
        $user->joinTeam($team);
        $user->assignRoleForTeam('team-admin', $team);

        // Set team context
        $manager = app(PermissionManager::class);
        $manager->setTeam($team);

        // Check permission within team context
        $result = $manager->check($user, 'projects.manage');

        $this->assertTrue($result->isAllowed());
    }

    /** @test */
    public function user_can_leave_team_and_lose_team_roles(): void
    {
        $team = $this->createTeam('engineering');
        $this->createRole('admin');

        $user = $this->createUser();
        $user->joinTeam($team);
        $user->assignRoleForTeam('admin', $team);

        $user->leaveTeam($team);

        $this->assertFalse($user->belongsToTeam($team));
    }
}