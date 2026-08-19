<?php

namespace HosseinHezami\PermissionManager\Exceptions;

use Exception;

class CyclicRoleInheritanceException extends Exception
{
    protected $message = 'Cyclic role inheritance detected. A role cannot inherit from itself or create a circular dependency.';
}