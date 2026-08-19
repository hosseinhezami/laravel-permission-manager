<?php

namespace HosseinHezami\PermissionManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermissionCondition extends Model
{
    protected $table = 'permission_conditions';

    protected $fillable = [
        'permission_id',
        'conditions',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'conditions' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get the permission this condition belongs to.
     */
    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class, 'permission_id');
    }

    /**
     * Scope for active conditions only.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}