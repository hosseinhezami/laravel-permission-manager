<?php

namespace HosseinHezami\PermissionManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PermissionSet extends Model
{
    protected $table = 'permission_sets';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'guard_name',
    ];

    /**
     * Get the permissions in this set.
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'permission_set_items',
            'permission_set_id',
            'permission_id'
        )->withTimestamps();
    }

    /**
     * Find a set by slug.
     */
    public static function findBySlug(string $slug): ?self
    {
        return static::where('slug', $slug)->first();
    }

    /**
     * Create a new permission set.
     */
    public static function createSet(array $data): self
    {
        return static::create([
            'name' => $data['name'],
            'slug' => $data['slug'] ?? \Illuminate\Support\Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'guard_name' => $data['guard_name'] ?? config('auth.defaults.guard', 'web'),
        ]);
    }

    /**
     * Assign permissions to this set.
     */
    public function assignPermissions($permissions): self
    {
        $permissions = is_array($permissions) ? $permissions : [$permissions];
        $permissionIds = Permission::whereIn('route', $permissions)->pluck('id');
        
        $this->permissions()->syncWithoutDetaching($permissionIds);
        
        return $this;
    }

    /**
     * Revoke permissions from this set.
     */
    public function revokePermissions($permissions): self
    {
        $permissions = is_array($permissions) ? $permissions : [$permissions];
        $permissionIds = Permission::whereIn('route', $permissions)->pluck('id');
        
        $this->permissions()->detach($permissionIds);
        
        return $this;
    }
}