<?php

namespace HosseinHezami\PermissionManager\Exceptions;

use Exception;

class PermissionAlreadyExists extends Exception
{
    public function __construct($message = "Permission already exists")
    {
        parent::__construct($message);
    }
}