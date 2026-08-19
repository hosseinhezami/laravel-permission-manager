<?php

namespace HosseinHezami\PermissionManager\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class UserPermission extends Pivot
{
    protected $table = 'user_permissions';

    protected $fillable = [
        'user_id',
        'permission_id',
        'effect',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];
}