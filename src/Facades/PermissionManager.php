<?php

namespace HosseinHezami\PermissionManager\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * Facade for PermissionManager.
 */
class PermissionManager extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \HosseinHezami\PermissionManager\PermissionManager::class;
    }
}
