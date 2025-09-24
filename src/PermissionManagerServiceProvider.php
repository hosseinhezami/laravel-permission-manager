<?php

namespace HosseinHezami\PermissionManager;

use HosseinHezami\PermissionManager\Console;
use HosseinHezami\PermissionManager\Facades\PermissionManager as PermissionManagerFacade;
use HosseinHezami\PermissionManager\Middleware\CheckPermission;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Service provider for the Permission Manager package.
 */
class PermissionManagerServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Merge config
        $this->mergeConfigFrom(__DIR__.'/../config/permission-manager.php', 'permission-manager');

        // Bind the PermissionManager
        $this->app->singleton(PermissionManager::class, function () {
            return new PermissionManager();
        });
    }

    public function boot()
    {
        // Publishables
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/permission-manager.php' => config_path('permission-manager.php'),
            ], 'config');

            $this->publishes([
                __DIR__.'/../database/migrations/' => database_path('migrations'),
            ], 'migrations');

            // Register commands
            $this->commands([
                Console\InstallCommand::class,
                Console\RoleListCommand::class,
                Console\RoleCreateCommand::class,
                Console\RoleUpdateCommand::class,
                Console\RoleDeleteCommand::class,
                Console\PermissionListCommand::class,
                Console\PermissionCreateCommand::class,
                Console\PermissionDeleteCommand::class,
                Console\PermissionSyncRoutesCommand::class,
                Console\RoleAssignPermissionCommand::class,
                Console\RoleRevokePermissionCommand::class,
                Console\RoleImportCommand::class,
                Console\RoleExportCommand::class,
                Console\UserAssignRoleCommand::class,
                Console\UserRevokeRoleCommand::class,
            ]);
        }

        // Blade directives
        Blade::directive('hasRole', function ($role) {
            return "<?php if (auth()->check() && auth()->user()->hasRole({$role})): ?>";
        });
        Blade::directive('endhasRole', function () {
            return '<?php endif; ?>';
        });
        Blade::directive('hasPermission', function ($permission) {
            return "<?php if (auth()->check() && auth()->user()->hasPermissionTo({$permission})): ?>";
        });
        Blade::directive('endhasPermission', function () {
            return '<?php endif; ?>';
        });

        // Register Gates
        Gate::define('has-permission', function ($user, $permission) {
            return $user->hasPermissionTo($permission);
        });

        // Register middleware
        Route::aliasMiddleware('pm', CheckPermission::class);

        // Load migrations
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}