<?php

namespace HosseinHezami\PermissionManager\Exceptions;

use Exception;

class PermissionDoesNotExist extends Exception
{
    public function __construct($message = "Permission does not exist")
    {
        parent::__construct($message);
    }
}