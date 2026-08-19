<?php

namespace HosseinHezami\PermissionManager\Support;

use Illuminate\Support\Facades\Blade;

/**
 * Registers all Blade directives for the permission manager.
 */
class BladeDirectives
{
    /**
     * Register all Blade directives.
     */
    public static function register(): void
    {
        // Legacy directives (backward compatibility)
        static::registerLegacyDirectives();

        // Role directives
        static::registerRoleDirectives();

        // Permission directives
        static::registerPermissionDirectives();

        // Any/All directives
        static::registerCollectionDirectives();
    }

    /**
     * Register legacy directives for backward compatibility.
     */
    protected static function registerLegacyDirectives(): void
    {
        Blade::directive('hasRole', function ($role) {
            return "<?php if (auth()->check() && auth()->user()->hasRole({$role})): ?>";
        });
        Blade::directive('endHasRole', function () {
            return '<?php endif; ?>';
        });

        Blade::directive('hasPermission', function ($permission) {
            return "<?php if (auth()->check() && auth()->user()->hasPermissionTo({$permission})): ?>";
        });
        Blade::directive('endHasPermission', function () {
            return '<?php endif; ?>';
        });
    }

    /**
     * Register role-based directives.
     */
    protected static function registerRoleDirectives(): void
    {
        Blade::directive('role', function ($role) {
            return "<?php if (auth()->check() && auth()->user()->hasRole({$role})): ?>";
        });
        Blade::directive('endrole', function () {
            return '<?php endif; ?>';
        });

        Blade::directive('unlesssrole', function ($role) {
            return "<?php if (auth()->check() && !auth()->user()->hasRole({$role})): ?>";
        });
        Blade::directive('endunlesssrole', function () {
            return '<?php endif; ?>';
        });

        Blade::directive('hasanyrole', function ($roles) {
            return "<?php if (auth()->check() && auth()->user()->hasAnyRole({$roles})): ?>";
        });
        Blade::directive('endhasanyrole', function () {
            return '<?php endif; ?>';
        });

        Blade::directive('hasallroles', function ($roles) {
            return "<?php if (auth()->check() && auth()->user()->hasAllRoles({$roles})): ?>";
        });
        Blade::directive('endhasallroles', function () {
            return '<?php endif; ?>';
        });
    }

    /**
     * Register permission-based directives.
     */
    protected static function registerPermissionDirectives(): void
    {
        Blade::directive('permission', function ($permission) {
            return "<?php if (auth()->check() && auth()->user()->hasPermissionTo({$permission})): ?>";
        });
        Blade::directive('endpermission', function () {
            return '<?php endif; ?>';
        });

        Blade::directive('unlesspermission', function ($permission) {
            return "<?php if (auth()->check() && !auth()->user()->hasPermissionTo({$permission})): ?>";
        });
        Blade::directive('endunlesspermission', function () {
            return '<?php endif; ?>';
        });

        Blade::directive('cannotpermission', function ($permission) {
            return "<?php if (auth()->check() && !auth()->user()->hasPermissionTo({$permission})): ?>";
        });
        Blade::directive('endcannotpermission', function () {
            return '<?php endif; ?>';
        });

        Blade::directive('canpermission', function ($expression) {
            return "<?php if (auth()->check() && auth()->user()->canPermission({$expression})): ?>";
        });
        Blade::directive('endcanpermission', function () {
            return '<?php endif; ?>';
        });
    }

    /**
     * Register collection-based directives (any/all).
     */
    protected static function registerCollectionDirectives(): void
    {
        Blade::directive('hasanypermission', function ($permissions) {
            return "<?php if (auth()->check() && auth()->user()->hasAnyPermission({$permissions})): ?>";
        });
        Blade::directive('endhasanypermission', function () {
            return '<?php endif; ?>';
        });

        Blade::directive('hasallpermissions', function ($permissions) {
            return "<?php if (auth()->check() && auth()->user()->hasAllPermissions({$permissions})): ?>";
        });
        Blade::directive('endhasallpermissions', function () {
            return '<?php endif; ?>';
        });
    }
}