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
        $this->ttl = config('permission-manager.cache_duration', 60);
        $this->useTags = config('permission-manager.cache.use_tags', false);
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
        $ttl = $ttl ?? $this->ttl;

        Cache::put($key, $value, $ttl * 60);
    }

    /**
     * Remember a value in cache.
     */
    public function remember(string $key, callable $callback, ?int $ttl = null)
    {
        $ttl = $ttl ?? $this->ttl;

        return Cache::remember($key, $ttl * 60, $callback);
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
        } catch (\BadMethodCallException $e) {
            return false;
        }
    }

    /**
     * Store a value with tags.
     */
    public function putTagged(array $tags, string $key, $value, ?int $ttl = null): void
    {
        $ttl = $ttl ?? $this->ttl;

        if ($this->supportsTags()) {
            Cache::tags($tags)->put($key, $value, $ttl * 60);
        } else {
            $this->put($key, $value, $ttl);
        }
    }

    /**
     * Remember a value with tags.
     */
    public function rememberTagged(array $tags, string $key, callable $callback, ?int $ttl = null)
    {
        $ttl = $ttl ?? $this->ttl;

        if ($this->supportsTags()) {
            return Cache::tags($tags)->remember($key, $ttl * 60, $callback);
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
                Cache::tags([\HosseinHezami\PermissionManager\Support\CacheKeys::userTag($userId)])->flush();
            } catch (\Throwable $e) {
                // Fallback if tags fail
                Cache::forget(\HosseinHezami\PermissionManager\Support\CacheKeys::userPermissions($userId));
                Cache::forget(\HosseinHezami\PermissionManager\Support\CacheKeys::userPermissions($userId) . '.direct');
                Cache::forget(\HosseinHezami\PermissionManager\Support\CacheKeys::userRoles($userId));
                Cache::forget(\HosseinHezami\PermissionManager\Support\CacheKeys::userSnapshot($userId));
            }
        } else {
            Cache::forget(\HosseinHezami\PermissionManager\Support\CacheKeys::userPermissions($userId));
            Cache::forget(\HosseinHezami\PermissionManager\Support\CacheKeys::userPermissions($userId) . '.direct');
            Cache::forget(\HosseinHezami\PermissionManager\Support\CacheKeys::userRoles($userId));
            Cache::forget(\HosseinHezami\PermissionManager\Support\CacheKeys::userSnapshot($userId));
            
            // Also clear legacy keys
            Cache::forget('permission_manager.user_permissions.' . $userId . '.all');
            Cache::forget('permission_manager.user_permissions.' . $userId . '.direct');
        }
    }

    /**
     * Flush all role permissions cache.
     */
    public function flushRole(int $roleId): void
    {
        if ($this->supportsTags()) {
            Cache::tags([CacheKeys::roleTag($roleId)])->flush();
        } else {
            Cache::forget(CacheKeys::rolePermissions($roleId));
            Cache::forget(CacheKeys::roleInherits($roleId));
        }
    }

    /**
     * Flush a permission and all dependent caches.
     * This triggers hierarchical invalidation.
     */
    public function flushPermission(int $permissionId): void
    {
        if ($this->supportsTags()) {
            Cache::tags([CacheKeys::permissionTag($permissionId)])->flush();
        } else {
            Cache::forget(CacheKeys::permissionMeta($permissionId));
        }

        // Invalidate global lists
        Cache::forget(CacheKeys::permissionsList());
    }

    /**
     * Flush all permission manager cache.
     */
    public function flushAll(): void
    {
        if ($this->supportsTags()) {
            try {
                Cache::tags([\HosseinHezami\PermissionManager\Support\CacheKeys::globalTag()])->flush();
            } catch (\Throwable $e) {
                // Fallback
                Cache::flush();
            }
        } else {
            // Fallback: flush common keys
            Cache::forget(\HosseinHezami\PermissionManager\Support\CacheKeys::permissionsList());
            Cache::forget(\HosseinHezami\PermissionManager\Support\CacheKeys::rolesList());
            
            // For tests, use the general flush
            try {
                Cache::flush();
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }

    /**
     * Invalidate user caches when a role changes.
     * This finds all users with the role and flushes their cache.
     */
    public function invalidateUsersOfRole(int $roleId): void
    {
        $roleModel = config('permission-manager.models.role');
        $role = $roleModel::find($roleId);

        if (!$role) {
            return;
        }

        $userIds = $role->users()->pluck('id');

        foreach ($userIds as $userId) {
            $this->flushUser($userId);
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

        $roleIds = $permission->roles()->pluck('id');

        foreach ($roleIds as $roleId) {
            $this->flushRole($roleId);
            $this->invalidateUsersOfRole($roleId);
        }
    }
}