<?php

namespace HosseinHezami\PermissionManager\Tests\Integration;

use HosseinHezami\PermissionManager\Models\PermissionAudit;
use HosseinHezami\PermissionManager\Events\RoleAssigned;
use HosseinHezami\PermissionManager\Listeners\AuditLogger;
use HosseinHezami\PermissionManager\Tests\TestCase;

class AuditLoggingTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // Enable audit logging for these tests
        $app['config']->set('permission-manager.audit.enabled', true);
    }

    /** @test */
    public function it_logs_role_assignment(): void
    {
        $user = $this->createUser();
        $this->createRole('admin');

        $listener = new AuditLogger();
        $event = new RoleAssigned($user, 'admin');
        $listener->handleRoleAssigned($event);

        $this->assertDatabaseHas('permission_audits', [
            'action' => 'assigned',
            'subject_type' => 'user',
        ]);
    }

    /** @test */
    public function it_records_audit_with_metadata(): void
    {
        $actor = $this->createUser();

        PermissionAudit::record([
            'actor_id' => $actor->id,
            'action' => 'granted',
            'subject_type' => 'role',
            'subject_id' => 5,
            'metadata' => ['permission_route' => 'users.edit'],
        ]);

        $audit = PermissionAudit::first();

        $this->assertEquals('granted', $audit->action);
        $this->assertIsArray($audit->metadata);
        $this->assertEquals('users.edit', $audit->metadata['permission_route']);
    }

    /** @test */
    public function it_scopes_audits_by_actor(): void
    {
        $actor1 = $this->createUser();
        $actor2 = $this->createUser();

        PermissionAudit::record(['actor_id' => $actor1->id, 'action' => 'granted']);
        PermissionAudit::record(['actor_id' => $actor2->id, 'action' => 'revoked']);

        $audits = PermissionAudit::byActor($actor1->id)->get();

        $this->assertCount(1, $audits);
        $this->assertEquals($actor1->id, $audits->first()->actor_id);
    }

    /** @test */
    public function it_scopes_audits_by_action(): void
    {
        $actor = $this->createUser();

        PermissionAudit::record(['actor_id' => $actor->id, 'action' => 'granted']);
        PermissionAudit::record(['actor_id' => $actor->id, 'action' => 'revoked']);

        $audits = PermissionAudit::action('granted')->get();

        $this->assertCount(1, $audits);
        $this->assertEquals('granted', $audits->first()->action);
    }
}