<?php

namespace HosseinHezami\PermissionManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermissionGroup extends Model
{
    protected $table = 'permission_groups';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'guard_name',
        'sort_order',
    ];

    /**
     * Get the permissions that belong to this group.
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class, 'group_id');
    }

    /**
     * Find a group by slug.
     */
    public static function findBySlug(string $slug): ?self
    {
        return static::where('slug', $slug)->first();
    }

    /**
     * Create a new group.
     */
    public static function createGroup(array $data): self
    {
        return static::create([
            'name' => $data['name'],
            'slug' => $data['slug'] ?? \Illuminate\Support\Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'guard_name' => $data['guard_name'] ?? config('auth.defaults.guard', 'web'),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);
    }
}