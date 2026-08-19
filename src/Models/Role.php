<?php

namespace HosseinHezami\PermissionManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use HosseinHezami\PermissionManager\Exceptions;
use HosseinHezami\PermissionManager\Exceptions\CyclicRoleInheritanceException;

class Role extends Model
{
    protected $table = 'roles';

    protected $guarded = [];

    /**
     * Get the permissions assigned to this role.
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            config('permission-manager.tables.role_permissions'),
            'role_id',
            'permission_id'
        );
    }

    /**
     * Get the users with this role.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            config('permission-manager.models.user'),
            config('permission-manager.tables.user_roles'),
            'role_id',
            'user_id'
        );
    }

    /**
     * Get the roles that this role inherits from.
     */
    public function inherits(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'role_inherits',
            'role_id',
            'inherits_id'
        )->withPivot('level')->withTimestamps();
    }

    /**
     * Get the roles that inherit from this role.
     */
    public function children(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'role_inherits',
            'inherits_id',
            'role_id'
        )->withPivot('level')->withTimestamps();
    }

    /**
     * Assign permissions to this role.
     */
    public function assignPermission($routes)
    {
        $routes = is_array($routes) ? $routes : [$routes];
        $permissions = Permission::whereIn('route', $routes)->pluck('id');

        $this->permissions()->syncWithoutDetaching($permissions);
        $this->forgetCachedPermissions();

        return $this;
    }

    /**
     * Revoke permissions from this role.
     */
    public function revokePermission($routes)
    {
        $routes = is_array($routes) ? $routes : [$routes];
        $permissions = Permission::whereIn('route', $routes)->pluck('id');

        $this->permissions()->detach($permissions);
        $this->forgetCachedPermissions();

        return $this;
    }

    /**
     * Make this role inherit from another role.
     */
    public function inheritFrom($role): self
    {
        $parentRole = $this->getRoleModel($role);

        // Check for cyclic inheritance
        if ($this->wouldCreateCycle($parentRole)) {
            throw new CyclicRoleInheritanceException(
                "Cannot inherit from '{$parentRole->slug}': would create cyclic inheritance"
            );
        }

        if (!$this->inherits->contains($parentRole->id)) {
            $level = $this->inherits->count() + 1;
            $this->inherits()->attach($parentRole->id, ['level' => $level]);
            $this->load('inherits');
            $this->forgetCachedPermissions();
        }

        return $this;
    }

    /**
     * Remove inheritance from a role.
     */
    public function removeInheritance($role): self
    {
        $parentRole = $this->getRoleModel($role);

        $this->inherits()->detach($parentRole->id);
        $this->load('inherits');
        $this->forgetCachedPermissions();

        return $this;
    }

    /**
     * Check if inheriting from a role would create a cycle.
     */
    protected function wouldCreateCycle($parentRole): bool
    {
        // Cannot inherit from itself
        if ($this->id === $parentRole->id) {
            return true;
        }

        // Check if parent already inherits from this role (directly or indirectly)
        $visited = collect([$this->id]);
        $queue = collect([$parentRole->id]);

        while ($queue->isNotEmpty()) {
            $currentId = $queue->shift();
            
            if ($visited->contains($currentId)) {
                return true;
            }

            $visited->push($currentId);

            $currentRole = Role::find($currentId);
            if ($currentRole) {
                $queue = $queue->merge($currentRole->inherits->pluck('id'));
            }
        }

        return false;
    }
    
    /**
     * Get all permissions including inherited ones (recursive with cycle detection).
     */
    public function getAllPermissions(): Collection
    {
        $roleId = $this->id;
        $cacheKey = 'permission_manager.roles_permissions.' . $roleId;
        $ttl = (int) config('permission-manager.cache_duration', 60) * 60;

        // Check cache first (avoids closure serialization issues)
        $cached = cache()->get($cacheKey);
        if ($cached !== null) {
            return $cached instanceof Collection ? $cached : collect($cached);
        }

        // Build permissions list (using current instance - no closure capture)
        $allRoutes = collect();
        $visited = [];
        $this->collectPermissionsRecursively($allRoutes, $visited);
        $result = $allRoutes->unique()->values();

        // Cache only the Collection of strings (safe to serialize)
        if ($ttl > 0) {
            cache()->put($cacheKey, $result, $ttl);
        }

        return $result;
    }
    
    /**
     * Recursively collect permissions from this role and all ancestors.
     */
    protected function collectPermissionsRecursively(Collection &$allRoutes, array &$visited): void
    {
        if (in_array($this->id, $visited)) {
            return;
        }
        $visited[] = $this->id;

        // Ensure permissions are loaded
        if (!$this->relationLoaded('permissions')) {
            $this->load('permissions');
        }

        foreach ($this->permissions as $permission) {
            $allRoutes->push($permission->route);
        }

        // Ensure inherits relation is loaded
        if (!$this->relationLoaded('inherits')) {
            $this->load('inherits');
        }

        foreach ($this->inherits as $parentRole) {
            if (!$parentRole->relationLoaded('permissions')) {
                $parentRole->load('permissions');
            }
            if (!$parentRole->relationLoaded('inherits')) {
                $parentRole->load('inherits');
            }
            $parentRole->collectPermissionsRecursively($allRoutes, $visited);
        }
    }

    /**
     * Get all inherited permissions recursively with cycle detection.
     */
    protected function getInheritedPermissionsRecursive(array &$visited = []): Collection
    {
        // Cycle detection
        if (in_array($this->id, $visited)) {
            return collect();
        }

        $visited[] = $this->id;
        $permissions = collect();
        
        if (!$this->relationLoaded('inherits')) {
            $this->load('inherits');
        }

        foreach ($this->inherits as $inheritedRole) {
            
            $permissions = $permissions->merge($inheritedRole->permissions->pluck('route'));
            
            $nestedPerms = $inheritedRole->getInheritedPermissionsRecursive($visited);
            $permissions = $permissions->merge($nestedPerms);
        }

        return $permissions->unique();
    }
    
    /**
     * Check if this role has a specific permission.
     */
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

    /**
     * Forget cached permissions for this role.
     */
    public function forgetCachedPermissions(): void
    {
        $cacheService = app(\HosseinHezami\PermissionManager\Services\CacheService::class);
        $cacheService->flushRole($this->id);
        
        // Also clear the legacy key
        cache()->forget('permission_manager.roles_permissions.' . $this->id);
        
        // Invalidate all users who have this role
        $cacheService->invalidateUsersOfRole($this->id);
    }

    /**
     * Match route against pattern with wildcard support.
     */
    protected function matchesPattern(string $pattern, string $route): bool
    {
        if ($pattern === $route) {
            return true;
        }

        $regex = str_replace(['*', '?'], ['.*', '.+'], $pattern);

        return (bool) preg_match('/^' . $regex . '$/', $route);
    }

    /**
     * Create a new role.
     */
    public static function create(array $data): self
    {
        if (static::where('slug', $data['slug'])->exists()) {
            throw new Exceptions\RoleAlreadyExists("Role with slug '{$data['slug']}' already exists.");
        }

        $data['guard_name'] = $data['guard_name'] ?? config('auth.defaults.guard', 'web');

        return static::query()->create($data);
    }

    /**
     * Find a role by slug.
     */
    public static function findBySlug(string $slug): self
    {
        return static::where('slug', $slug)->firstOr(function () use ($slug) {
            throw new Exceptions\RoleDoesNotExist("Role with slug '$slug' does not exist.");
        });
    }

    /**
     * Scope for a specific guard.
     */
    public function scopeForGuard($query, string $guard)
    {
        return $query->where('guard_name', $guard);
    }

    /**
     * Helper to get Role model instance.
     */
    protected function getRoleModel($role)
    {
        if (is_string($role)) {
            return static::findBySlug($role);
        }

        return $role;
    }

    /**
     * Get all permission models including inherited ones.
     * Unlike getAllPermissions() which returns route strings,
     * this returns full Permission model objects for use in AuthorizationManager.
     *
     * @return Collection
     */
    public function getAllPermissionModels(): Collection
    {
        $allPermissions = collect();
        $visited = [];

        $this->collectPermissionModelsRecursively($allPermissions, $visited);

        return $allPermissions->unique('id');
    }

    /**
     * Recursively collect permission models from this role and all ancestors.
     *
     * @param Collection $allPermissions Reference to collect permission models
     * @param array $visited Cycle detection
     */
    protected function collectPermissionModelsRecursively(Collection &$allPermissions, array &$visited): void
    {
        // Cycle detection - prevent infinite loop
        if (in_array($this->id, $visited)) {
            return;
        }
        $visited[] = $this->id;

        // Ensure permissions are loaded
        if (!$this->relationLoaded('permissions')) {
            $this->load('permissions');
        }

        // Add this role's direct permissions
        foreach ($this->permissions as $permission) {
            $allPermissions->push($permission);
        }

        // Ensure inherits relation is loaded
        if (!$this->relationLoaded('inherits')) {
            $this->load('inherits');
        }

        // Recursively collect from inherited roles
        foreach ($this->inherits as $parentRole) {
            // Load parent's permissions and inherits before recursing
            if (!$parentRole->relationLoaded('permissions')) {
                $parentRole->load('permissions');
            }
            if (!$parentRole->relationLoaded('inherits')) {
                $parentRole->load('inherits');
            }

            $parentRole->collectPermissionModelsRecursively($allPermissions, $visited);
        }
    }
}