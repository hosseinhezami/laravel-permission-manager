<?php

namespace HosseinHezami\PermissionManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Team extends Model
{
    protected $table = 'teams';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'metadata',
        'is_active',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get the users that belong to this team.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            config('permission-manager.models.user'),
            config('permission-manager.tables.team_user', 'team_user'),
            'team_id',
            'user_id'
        )->withTimestamps();
    }

    /**
     * Find a team by slug.
     */
    public static function findBySlug(string $slug): ?self
    {
        return static::where('slug', $slug)->first();
    }

    /**
     * Create a new team.
     */
    public static function createTeam(array $data): self
    {
        return static::create([
            'name' => $data['name'],
            'slug' => $data['slug'] ?? \Illuminate\Support\Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'metadata' => $data['metadata'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * Scope for active teams only.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}