<?php

namespace HosseinHezami\PermissionManager\Exceptions;

use Exception;

class RoleDoesNotExist extends Exception
{
    public function __construct($message = "Role does not exist")
    {
        parent::__construct($message);
    }
}