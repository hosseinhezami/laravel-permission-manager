<?php

namespace HosseinHezami\PermissionManager\Events;

use Illuminate\Queue\SerializesModels;

class RoleAssigned extends PermissionEvent
{
    use SerializesModels;

    public $user;
    public string $roleSlug;
    public ?int $teamId;

    public function __construct($user, string $roleSlug, ?int $teamId = null)
    {
        parent::__construct();
        $this->user = $user;
        $this->roleSlug = $roleSlug;
        $this->teamId = $teamId;
    }
}