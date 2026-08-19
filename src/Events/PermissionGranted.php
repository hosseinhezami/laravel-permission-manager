<?php

namespace HosseinHezami\PermissionManager\Events;

use Illuminate\Queue\SerializesModels;

class PermissionGranted extends PermissionEvent
{
    use SerializesModels;

    public $subject;       // User or Role
    public string $subjectType;
    public string $permissionRoute;
    public string $effect;

    public function __construct($subject, string $subjectType, string $permissionRoute, string $effect = 'allow')
    {
        parent::__construct();
        $this->subject = $subject;
        $this->subjectType = $subjectType;
        $this->permissionRoute = $permissionRoute;
        $this->effect = $effect;
    }
}