<?php

namespace HosseinHezami\PermissionManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use HosseinHezami\PermissionManager\Exceptions;

class Permission extends Model
{
    protected $table = 'permissions';

    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
    ];

    /**
     * Get the roles that have this permission.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            config('permission-manager.tables.role_permissions'),
            'permission_id',
            'role_id'
        );
    }

    /**
     * Get the group this permission belongs to.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(PermissionGroup::class, 'group_id');
    }

    /**
     * Create a new permission.
     */
    public static function create(array $data): self
    {
        if (static::where('route', $data['route'])->exists()) {
            throw new Exceptions\PermissionAlreadyExists("Permission with route '{$data['route']}' already exists.");
        }

        $data['guard_name'] = $data['guard_name'] ?? config('auth.defaults.guard', 'web');

        return static::query()->create($data);
    }

    /**
     * Find a permission by route.
     */
    public static function findByRoute(string $route): self
    {
        return static::where('route', $route)->firstOr(function () use ($route) {
            throw new Exceptions\PermissionDoesNotExist("Permission with route '$route' does not exist.");
        });
    }

    /**
     * Assign this permission to a group.
     */
    public function assignToGroup($group): self
    {
        $groupModel = $this->getGroupModel($group);
        
        $this->group_id = $groupModel->id;
        $this->save();
        
        return $this;
    }

    /**
     * Remove this permission from its group.
     */
    public function removeFromGroup(): self
    {
        $this->group_id = null;
        $this->save();
        
        return $this;
    }

    /**
     * Scope for a specific guard.
     */
    public function scopeForGuard($query, string $guard)
    {
        return $query->where('guard_name', $guard);
    }

    /**
     * Scope for a specific group.
     */
    public function scopeInGroup($query, $group)
    {
        $groupModel = $this->getGroupModel($group);
        return $query->where('group_id', $groupModel->id);
    }

    /**
     * Helper to get Group model instance.
     */
    protected function getGroupModel($group)
    {
        if (is_string($group)) {
            return PermissionGroup::findBySlug($group) ?? PermissionGroup::createGroup(['name' => $group]);
        }

        return $group;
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

    /**
     * Get the conditions attached to this permission.
     */
    public function conditions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PermissionCondition::class, 'permission_id');
    }

    /**
     * Get active conditions for this permission.
     */
    public function activeConditions()
    {
        return $this->conditions()->active();
    }

    /**
     * Check if this permission has any active conditions.
     */
    public function hasConditions(): bool
    {
        return $this->activeConditions()->exists();
    }
}