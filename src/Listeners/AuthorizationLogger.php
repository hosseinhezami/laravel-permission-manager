<?php

namespace HosseinHezami\PermissionManager\Listeners;

use HosseinHezami\PermissionManager\Events\AuthorizationDenied;
use HosseinHezami\PermissionManager\Models\AuthorizationLog;

/**
 * Listener that logs authorization checks (primarily denials).
 */
class AuthorizationLogger
{
    /**
     * Handle the AuthorizationDenied event.
     */
    public function handleAuthorizationDenied(AuthorizationDenied $event): void
    {
        $config = config('permission-manager.authorization_logging', []);

        if (!($config['enabled'] ?? false)) {
            return;
        }

        // Apply sample rate if configured
        $sampleRate = $config['sample_rate'] ?? 1.0;
        if ($sampleRate < 1.0 && (mt_rand() / mt_getrandmax()) > $sampleRate) {
            return;
        }

        AuthorizationLog::record([
            'user_id' => $event->user->id ?? null,
            'ability' => $event->ability,
            'resource_type' => null,
            'resource_id' => null,
            'allowed' => false,
            'reason' => $event->reason,
            'source' => $event->source,
        ]);
    }
}