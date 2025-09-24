<?php

return [

    // Models
    'models' => [
        'role' => \HosseinHezami\PermissionManager\Models\Role::class,
        'permission' => \HosseinHezami\PermissionManager\Models\Permission::class,
        'user' => config('auth.providers.users.model'),
    ],

    // Tables
    'tables' => [
        'roles' => 'roles',
        'permissions' => 'permissions',
        'role_permissions' => 'role_permissions',
        'user_roles' => 'user_roles',
    ],

    'cache_duration' => 60, // Cache permissions for 60 minutes
    'log_denials' => false, // Log permission denials
    'wildcards' => true, // Enable wildcard support

];
