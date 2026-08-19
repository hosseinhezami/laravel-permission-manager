<?php

namespace HosseinHezami\PermissionManager\Events;

use Illuminate\Queue\SerializesModels;

class AuthorizationDenied extends PermissionEvent
{
    use SerializesModels;

    public $user;
    public string $ability;
    public string $reason;
    public ?string $source;

    public function __construct($user, string $ability, string $reason, ?string $source = null)
    {
        parent::__construct();
        $this->user = $user;
        $this->ability = $ability;
        $this->reason = $reason;
        $this->source = $source;
    }
}