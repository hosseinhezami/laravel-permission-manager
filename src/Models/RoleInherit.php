<?php

namespace HosseinHezami\PermissionManager\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class RoleInherit extends Pivot
{
    protected $table = 'role_inherits';

    protected $fillable = [
        'role_id',
        'inherits_id',
        'level',
    ];
}