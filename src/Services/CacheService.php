<?php

namespace HosseinHezami\PermissionManager\Services;

use Illuminate\Support\Facades\Cache;
use HosseinHezami\PermissionManager\Support\CacheKeys;

/**
 * Centralized cache service with smart invalidation.
 * Supports cache tags when the driver allows (e.g., Redis, Memcached).
 */
class CacheService
{
    /**
     * The cache TTL in minutes.
     */
    protected int $ttl;

    /**
     * Whether to use cache tags.
     */
    protected bool $useTags;

    public function __construct()
    {
        $this->ttl = (int) config('permission-manager.cache_duration', 60);
        $this->useTags = (bool) config('permission-manager.cache.use_tags', false);
    }

    /**
     * Get a value from cache.
     */
    public function get(string $key)
    {
        return Cache::get($key);
    }

    /**
     * Store a value in cache.
     */
    public function put(string $key, $value, ?int $ttl = null): void
    {
        Cache::put($key, $value, ($ttl ?? $this->ttl) * 60);
    }

    /**
     * Remember a value in cache.
     */
    public function remember(string $key, callable $callback, ?int $ttl = null)
    {
        return Cache::remember($key, ($ttl ?? $this->ttl) * 60, $callback);
    }

    /**
     * Forget a cache key.
     */
    public function forget(string $key): void
    {
        Cache::forget($key);
    }

    /**
     * Check if cache tags are supported by the current driver.
     */
    public function supportsTags(): bool
    {
        if (!$this->useTags) {
            return false;
        }

        try {
            Cache::tags(['test']);
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Store a value with tags.
     */
    public function putTagged(array $tags, string $key, $value, ?int $ttl = null): void
    {
        if ($this->supportsTags()) {
            Cache::tags($tags)->put($key, $value, ($ttl ?? $this->ttl) * 60);
        } else {
            $this->put($key, $value, $ttl);
        }
    }

    /**
     * Remember a value with tags.
     */
    public function rememberTagged(array $tags, string $key, callable $callback, ?int $ttl = null)
    {
        if ($this->supportsTags()) {
            return Cache::tags($tags)->remember($key, ($ttl ?? $this->ttl) * 60, $callback);
        }

        return $this->remember($key, $callback, $ttl);
    }

    /**
     * Flush cache by tags.
     */
    public function flushTags(array $tags): void
    {
        if ($this->supportsTags()) {
            Cache::tags($tags)->flush();
        }
    }

    /**
     * Flush all user permissions cache.
     */
    public function flushUser(int $userId): void
    {
        if ($this->supportsTags()) {
            try {
                Cache::tags([CacheKeys::userTag($userId)])->flush();
            } catch (\Throwable $e) {
                $this->forgetUserKeys($userId);
            }
        } else {
            $this->forgetUserKeys($userId);
        }
    }

    /**
     * Forget all cache keys that belong to a user.
     */
    protected function forgetUserKeys(int $userId): void
    {
        Cache::forget(CacheKeys::userPermissions($userId));
        Cache::forget(CacheKeys::userPermissions($userId) . '.direct');
        Cache::forget(CacheKeys::userRoles($userId));
        Cache::forget(CacheKeys::userSnapshot($userId));

        // Legacy keys for backward compatibility
        Cache::forget('permission_manager.user_permissions.' . $userId . '.all');
        Cache::forget('permission_manager.user_permissions.' . $userId . '.direct');
    }

    /**
     * Flush all role permissions cache.
     */
    public function flushRole(int $roleId): void
    {
        if ($this->supportsTags()) {
            try {
                Cache::tags([CacheKeys::roleTag($roleId)])->flush();
            } catch (\Throwable $e) {
                $this->forgetRoleKeys($roleId);
            }
        } else {
            $this->forgetRoleKeys($roleId);
        }
    }

    /**
     * Forget all cache keys that belong to a role.
     */
    protected function forgetRoleKeys(int $roleId): void
    {
        Cache::forget(CacheKeys::rolePermissions($roleId));
        Cache::forget(CacheKeys::roleInherits($roleId));

        // Legacy key
        Cache::forget('permission_manager.roles_permissions.' . $roleId);
    }

    /**
     * Flush a permission and all dependent caches.
     */
    public function flushPermission(int $permissionId): void
    {
        if ($this->supportsTags()) {
            try {
                Cache::tags([CacheKeys::permissionTag($permissionId)])->flush();
            } catch (\Throwable $e) {
                Cache::forget(CacheKeys::permissionMeta($permissionId));
            }
        } else {
            Cache::forget(CacheKeys::permissionMeta($permissionId));
        }

        Cache::forget(CacheKeys::permissionsList());
    }

    /**
     * Flush all permission manager cache.
     */
    public function flushAll(): void
    {
        if ($this->supportsTags()) {
            try {
                Cache::tags([CacheKeys::globalTag()])->flush();
            } catch (\Throwable $e) {
                Cache::flush();
            }
        } else {
            Cache::forget(CacheKeys::permissionsList());
            Cache::forget(CacheKeys::rolesList());
        }
    }

    /**
     * Invalidate user caches when a role changes.
     * Finds every user holding the role and flushes their cache.
     */
    public function invalidateUsersOfRole(int $roleId): void
    {
        $roleModel = config('permission-manager.models.role');
        $role = $roleModel::find($roleId);

        if (!$role) {
            return;
        }

        // IMPORTANT: qualify the column with the table name.
        // The user_roles pivot now has its own "id" column, so a bare
        // "id" is ambiguous between "users" and "user_roles".
        $userIds = $role->users()->pluck('users.id');

        foreach ($userIds as $userId) {
            $this->flushUser((int) $userId);
        }
    }

    /**
     * Invalidate role caches when a permission changes.
     */
    public function invalidateRolesOfPermission(int $permissionId): void
    {
        $permissionModel = config('permission-manager.models.permission');
        $permission = $permissionModel::find($permissionId);

        if (!$permission) {
            return;
        }

        // Qualified for future-proofing (pivot joins)
        $roleIds = $permission->roles()->pluck('roles.id');

        foreach ($roleIds as $roleId) {
            $this->flushRole((int) $roleId);
            $this->invalidateUsersOfRole((int) $roleId);
        }
    }
}