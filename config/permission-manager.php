<?php

return [

    // Models
    'models' => [
        'role' => \HosseinHezami\PermissionManager\Models\Role::class,
        'permission' => \HosseinHezami\PermissionManager\Models\Permission::class,
        'user' => config('auth.providers.users.model'),
        'team' => \HosseinHezami\PermissionManager\Models\Team::class,
    ],

    // Tables
    'tables' => [
        'roles' => 'roles',
        'permissions' => 'permissions',
        'permission_groups' => 'permission_groups',
        'permission_sets' => 'permission_sets',
        'permission_set_items' => 'permission_set_items',
        'role_permissions' => 'role_permissions',
        'role_inherits' => 'role_inherits',
        'user_roles' => 'user_roles',
        'user_permissions' => 'user_permissions',
        'teams' => 'teams',
        'team_user' => 'team_user',
        'permission_conditions' => 'permission_conditions',
        'permission_audits' => 'permission_audits',
        'authorization_logs' => 'authorization_logs',
    ],

    'cache_duration' => 60,
    'log_denials' => false,
    'wildcards' => true,

    // Cache Configuration
    'cache' => [
        'enabled' => true,
        'prefix' => 'pm',
        'use_tags' => false, // Enable for Redis/Memcached drivers
        'ttl' => 60, // minutes
    ],

    // Super Admin Configuration
    'super_admin' => [
        'enabled' => true,
        'role_slug' => 'super-admin',
        'bypass_all' => true,
    ],

    // Direct Permissions Configuration
    'direct_permissions' => [
        'enabled' => true,
    ],

    // Teams / Multi-Tenancy Configuration
    'teams' => [
        'enabled' => true,
        'team_foreign_key' => 'team_id',
    ],

    // Audit Logging Configuration
    'audit' => [
        'enabled' => true,
        'log_mutations' => true,
    ],

    // Authorization Check Logging
    'authorization_logging' => [
        'enabled' => false,
        'denied_only' => true,
        'sample_rate' => 1.0,
    ],

    // ABAC / Condition Engine Configuration
    'conditions' => [
        'enabled' => true,
    ],

    // Route Sync Configuration
    'route_sync' => [
        'enabled' => true,
        'strategy' => 'route-name', // route-name, controller-action, resource-action
    ],

];