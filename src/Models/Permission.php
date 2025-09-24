<?php

namespace HosseinHezami\PermissionManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use HosseinHezami\PermissionManager\Exceptions;

class Permission extends Model
{
    protected $table = 'permissions';

    protected $guarded = [];
    
    public static function create(array $data): self
    {
        if (static::where('route', $data['route'])->exists()) {
            throw new Exceptions\PermissionAlreadyExists("Permission with route '{$data['route']}' already exists.");
        }
        return static::query()->create($data);
    }
    
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            config('permission-manager.tables.role_permissions'),
            'permission_id',
            'role_id'
        );
    }

    public static function findByRoute(string $route): self
    {
        return static::where('route', $route)->firstOr(function () use ($route) {
            throw new Exceptions\PermissionDoesNotExist("Permission with route '$route' does not exist.");
        });
    }
    
    private static function checkWildcardPermission($route)
    {
        $permissions = static::all();
        
        foreach ($permissions as $permission) {
            if (Str::is($permission->route, $route)) {
                return $permission;
            }
        }
        
        return null;
    }
}