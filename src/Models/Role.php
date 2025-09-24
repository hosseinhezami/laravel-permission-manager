<?php

namespace HosseinHezami\PermissionManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use HosseinHezami\PermissionManager\Exceptions;

class Role extends Model
{
    protected $table = 'roles';

    protected $guarded = [];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            config('permission-manager.tables.role_permissions'),
            'role_id',
            'permission_id'
        );
    }
    
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            config('permission-manager.models.user'),
            config('permission-manager.tables.user_roles'),
            'role_id',
            'user_id'
        );
    }
    
    public function assignPermission($routes)
    {
        $routes = is_array($routes) ? $routes : [$routes];
        $permissions = Permission::whereIn('route', $routes)->pluck('id');
        $this->permissions()->syncWithoutDetaching($permissions);
        $this->forgetCachedPermissions();
        return $this;
    }
    
    public function revokePermission($routes)
    {
        $routes = is_array($routes) ? $routes : [$routes];
        $permissions = Permission::whereIn('route', $routes)->pluck('id');
        $this->permissions()->detach($permissions);
        $this->forgetCachedPermissions();
        return $this;
    }
    
    public function hasPermissionTo(string $route): bool
    {
        $permissions = $this->getAllPermissions();

        if (!config('permission-manager.wildcards')) {
            return $permissions->contains($route);
        }

        foreach ($permissions as $pattern) {
            if ($this->matchesPattern($pattern, $route)) {
                return true;
            }
        }

        return false;
    }
    
    public function getAllPermissions(): Collection
    {
        return Cache::remember(
            'permission_manager.role_permissions.' . $this->id,
            config('permission-manager.cache_duration') * 60,
            function () {
                return $this->permissions->pluck('route');
            }
        );
    }
    
    public function forgetCachedPermissions(): void
    {
        Cache::forget('permission_manager.role_permissions.' . $this->id);
    }
    
    protected function matchesPattern(string $pattern, string $route): bool
    {
        if ($pattern === $route) {
            return true;
        }

        $regex = str_replace(['.', '*'], ['\.', '.*'], $pattern);
        return (bool) preg_match('/^' . $regex . '$/', $route);
    }
    
    public static function create(array $data): self
    {
        if (static::where('slug', $data['slug'])->exists()) {
            throw new Exceptions\RoleAlreadyExists("Role with slug '{$data['slug']}' already exists.");
        }
        
        return static::query()->create($data);
    }
    
    public static function findBySlug(string $slug): self
    {
        return static::where('slug', $slug)->firstOr(function () use ($slug) {
            throw new Exceptions\RoleDoesNotExist("Role with slug '$slug' does not exist.");
        });
    }
}