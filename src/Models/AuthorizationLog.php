<?php

namespace HosseinHezami\PermissionManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthorizationLog extends Model
{
    protected $table = 'authorization_logs';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'ability',
        'resource_type',
        'resource_id',
        'allowed',
        'reason',
        'source',
        'ip_address',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'allowed' => 'boolean',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Get the user associated with this log.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(
            config('permission-manager.models.user'),
            'user_id'
        );
    }

    /**
     * Scope for denied authorizations only.
     */
    public function scopeDenied($query)
    {
        return $query->where('allowed', false);
    }

    /**
     * Scope for allowed authorizations only.
     */
    public function scopeAllowed($query)
    {
        return $query->where('allowed', true);
    }

    /**
     * Create an authorization log record.
     */
    public static function record(array $data): self
    {
        return static::create(array_merge([
            'created_at' => now(),
            'ip_address' => request()->ip(),
        ], $data));
    }
}