<?php

namespace HosseinHezami\PermissionManager\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Base class for all permission manager events.
 */
abstract class PermissionEvent
{
    use Dispatchable, SerializesModels;

    /**
     * The ID of the user who triggered the event.
     */
    public ?int $actorId;

    /**
     * Create a new event instance.
     */
    public function __construct(?int $actorId = null)
    {
        $this->actorId = $actorId ?? auth()->id();
    }
}