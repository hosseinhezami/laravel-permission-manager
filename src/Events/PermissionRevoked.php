<?php

namespace HosseinHezami\PermissionManager\Events;

use Illuminate\Queue\SerializesModels;

class PermissionRevoked extends PermissionEvent
{
    use SerializesModels;

    public $subject;       // User or Role
    public string $subjectType;
    public string $permissionRoute;

    public function __construct($subject, string $subjectType, string $permissionRoute)
    {
        parent::__construct();
        $this->subject = $subject;
        $this->subjectType = $subjectType;
        $this->permissionRoute = $permissionRoute;
    }
}