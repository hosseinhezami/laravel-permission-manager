<?php

namespace HosseinHezami\PermissionManager\Listeners;

use HosseinHezami\PermissionManager\Events\RoleAssigned;
use HosseinHezami\PermissionManager\Events\RoleRevoked;
use HosseinHezami\PermissionManager\Events\PermissionGranted;
use HosseinHezami\PermissionManager\Events\PermissionRevoked;
use HosseinHezami\PermissionManager\Models\PermissionAudit;

/**
 * Listener that logs permission-related events to the audit table.
 */
class AuditLogger
{
    /**
     * Handle the RoleAssigned event.
     */
    public function handleRoleAssigned(RoleAssigned $event): void
    {
        if (!$this->isAuditEnabled()) {
            return;
        }

        PermissionAudit::record([
            'actor_id' => $event->actorId,
            'action' => 'assigned',
            'subject_type' => 'user',
            'subject_id' => $event->user->id ?? null,
            'role_id' => null,
            'permission_id' => null,
            'effect' => null,
            'metadata' => [
                'role_slug' => $event->roleSlug,
                'team_id' => $event->teamId,
            ],
        ]);
    }

    /**
     * Handle the RoleRevoked event.
     */
    public function handleRoleRevoked(RoleRevoked $event): void
    {
        if (!$this->isAuditEnabled()) {
            return;
        }

        PermissionAudit::record([
            'actor_id' => $event->actorId,
            'action' => 'revoked',
            'subject_type' => 'user',
            'subject_id' => $event->user->id ?? null,
            'role_id' => null,
            'permission_id' => null,
            'effect' => null,
            'metadata' => [
                'role_slug' => $event->roleSlug,
                'team_id' => $event->teamId,
            ],
        ]);
    }

    /**
     * Handle the PermissionGranted event.
     */
    public function handlePermissionGranted(PermissionGranted $event): void
    {
        if (!$this->isAuditEnabled()) {
            return;
        }

        PermissionAudit::record([
            'actor_id' => $event->actorId,
            'action' => 'granted',
            'subject_type' => $event->subjectType,
            'subject_id' => $event->subject->id ?? null,
            'role_id' => $event->subjectType === 'role' ? $event->subject->id : null,
            'permission_id' => null,
            'effect' => $event->effect,
            'metadata' => [
                'permission_route' => $event->permissionRoute,
            ],
        ]);
    }

    /**
     * Handle the PermissionRevoked event.
     */
    public function handlePermissionRevoked(PermissionRevoked $event): void
    {
        if (!$this->isAuditEnabled()) {
            return;
        }

        PermissionAudit::record([
            'actor_id' => $event->actorId,
            'action' => 'revoked',
            'subject_type' => $event->subjectType,
            'subject_id' => $event->subject->id ?? null,
            'role_id' => $event->subjectType === 'role' ? $event->subject->id : null,
            'permission_id' => null,
            'effect' => null,
            'metadata' => [
                'permission_route' => $event->permissionRoute,
            ],
        ]);
    }

    /**
     * Check if audit logging is enabled.
     */
    protected function isAuditEnabled(): bool
    {
        return config('permission-manager.audit.enabled', false);
    }
}