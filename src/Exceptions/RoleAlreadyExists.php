<?php

namespace HosseinHezami\PermissionManager\Exceptions;

use Exception;

class RoleAlreadyExists extends Exception
{
    public function __construct($message = "Role already exists")
    {
        parent::__construct($message);
    }
}