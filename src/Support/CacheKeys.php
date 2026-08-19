<?php

namespace HosseinHezami\PermissionManager\Support;

/**
 * Centralized cache key generation for the permission manager.
 * Provides consistent, structured cache keys across the package.
 */
class CacheKeys
{
    /**
     * The cache key prefix.
     */
    protected static string $prefix = 'pm';

    /**
     * Set a custom cache key prefix.
     */
    public static function setPrefix(string $prefix): void
    {
        static::$prefix = $prefix;
    }

    /**
     * Get the cache key prefix.
     */
    public static function getPrefix(): string
    {
        return config('permission-manager.cache.prefix', static::$prefix);
    }

    /**
     * Generate cache key for user permissions.
     */
    public static function userPermissions(int $userId): string
    {
        return static::getPrefix() . ":user:{$userId}:permissions";
    }

    /**
     * Generate cache key for user roles.
     */
    public static function userRoles(int $userId): string
    {
        return static::getPrefix() . ":user:{$userId}:roles";
    }

    /**
     * Generate cache key for user snapshot.
     */
    public static function userSnapshot(int $userId): string
    {
        return static::getPrefix() . ":user:{$userId}:snapshot";
    }

    /**
     * Generate cache key for role permissions.
     */
    public static function rolePermissions(int $roleId): string
    {
        return static::getPrefix() . ":role:{$roleId}:permissions";
    }

    /**
     * Generate cache key for role inheritance.
     */
    public static function roleInherits(int $roleId): string
    {
        return static::getPrefix() . ":role:{$roleId}:inherits";
    }

    /**
     * Generate cache key for permission metadata.
     */
    public static function permissionMeta(int $permissionId): string
    {
        return static::getPrefix() . ":permission:{$permissionId}:meta";
    }

    /**
     * Generate cache key for all permissions list.
     */
    public static function permissionsList(): string
    {
        return static::getPrefix() . ":permissions:list";
    }

    /**
     * Generate cache key for all roles list.
     */
    public static function rolesList(): string
    {
        return static::getPrefix() . ":roles:list";
    }

    /**
     * Get the user tag for cache tags.
     */
    public static function userTag(int $userId): string
    {
        return static::getPrefix() . ":user:{$userId}";
    }

    /**
     * Get the role tag for cache tags.
     */
    public static function roleTag(int $roleId): string
    {
        return static::getPrefix() . ":role:{$roleId}";
    }

    /**
     * Get the permission tag for cache tags.
     */
    public static function permissionTag(int $permissionId): string
    {
        return static::getPrefix() . ":permission:{$permissionId}";
    }

    /**
     * Get the global tag for all permission manager cache.
     */
    public static function globalTag(): string
    {
        return static::getPrefix() . ":global";
    }
}