<?php

namespace HosseinHezami\PermissionManager;

use HosseinHezami\PermissionManager\Console;
use HosseinHezami\PermissionManager\Facades\PermissionManager as PermissionManagerFacade;
use HosseinHezami\PermissionManager\Middleware\CheckPermission;
use HosseinHezami\PermissionManager\Middleware\CheckRole;
use HosseinHezami\PermissionManager\Middleware\SetTeamContext;
use HosseinHezami\PermissionManager\Authorization\AuthorizationManager;
use HosseinHezami\PermissionManager\Authorization\WildcardMatcher;
use HosseinHezami\PermissionManager\Authorization\ConditionEvaluator;
use HosseinHezami\PermissionManager\Authorization\ContextResolver;
use HosseinHezami\PermissionManager\Authorization\PolicyResolver;
use HosseinHezami\PermissionManager\Support\TeamContext;
use HosseinHezami\PermissionManager\Support\MiddlewareParser;
use HosseinHezami\PermissionManager\Support\BladeDirectives;
use HosseinHezami\PermissionManager\Support\SnapshotBuilder;
use HosseinHezami\PermissionManager\Services\RoutePermissionService;
use HosseinHezami\PermissionManager\Services\CacheService;
use HosseinHezami\PermissionManager\Listeners\AuditLogger;
use HosseinHezami\PermissionManager\Listeners\AuthorizationLogger;
use HosseinHezami\PermissionManager\Events\RoleAssigned;
use HosseinHezami\PermissionManager\Events\RoleRevoked;
use HosseinHezami\PermissionManager\Events\PermissionGranted;
use HosseinHezami\PermissionManager\Events\PermissionRevoked;
use HosseinHezami\PermissionManager\Events\AuthorizationDenied;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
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

        // Register Core Engine Singletons
        $this->app->singleton(WildcardMatcher::class, function ($app) {
            return new WildcardMatcher();
        });

        $this->app->singleton(TeamContext::class, function ($app) {
            return new TeamContext();
        });

        $this->app->singleton(MiddlewareParser::class, function ($app) {
            return new MiddlewareParser();
        });

        $this->app->singleton(ConditionEvaluator::class, function ($app) {
            return new ConditionEvaluator();
        });

        $this->app->singleton(PolicyResolver::class, function ($app) {
            return new PolicyResolver();
        });

        $this->app->singleton(CacheService::class, function ($app) {
            return new CacheService();
        });

        $this->app->singleton(SnapshotBuilder::class, function ($app) {
            return new SnapshotBuilder();
        });

        $this->app->singleton(ContextResolver::class, function ($app) {
            return new ContextResolver(
                $app->make(ConditionEvaluator::class),
                $app->make(TeamContext::class)
            );
        });

        $this->app->singleton(AuthorizationManager::class, function ($app) {
            $manager = new AuthorizationManager(
                $app->make(WildcardMatcher::class),
                $app->make(ContextResolver::class),
                $app->make(TeamContext::class)
            );

            $manager->setPolicyResolver($app->make(PolicyResolver::class));

            return $manager;
        });

        $this->app->singleton(RoutePermissionService::class, function ($app) {
            return new RoutePermissionService();
        });
    }

    public function boot()
    {
        // Publishes
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/permission-manager.php' => config_path('permission-manager.php'),
                __DIR__.'/../database/migrations/' => database_path('migrations')
            ], 'migrations');
        }

        // Register commands
        $this->commands([
            // Original commands
            Console\InstallCommand::class,
            Console\RoleListCommand::class,
            Console\RoleCreateCommand::class,
            Console\RoleUpdateCommand::class,
            Console\RoleDeleteCommand::class,
            Console\PermissionListCommand::class,
            Console\PermissionCreateCommand::class,
            Console\PermissionDeleteCommand::class,
            Console\PermissionSyncRoutesCommand::class,
            Console\PermissionGenerateResourceCommand::class,
            Console\PermissionCheckCommand::class,
            Console\RoleAssignPermissionCommand::class,
            Console\RoleRevokePermissionCommand::class,
            Console\RoleImportCommand::class,
            Console\RoleExportCommand::class,
            Console\UserAssignRoleCommand::class,
            Console\UserRevokeRoleCommand::class,

            // New DX commands
            Console\PermissionWhyCommand::class,
            Console\PermissionDoctorCommand::class,
            Console\PermissionTreeCommand::class,
            Console\PermissionExplainCommand::class,
            Console\CacheWarmCommand::class,
            Console\CacheClearCommand::class,
            Console\PermissionPruneCommand::class,
            Console\PermissionValidateCommand::class,
        ]);

        // Register Blade directives
        BladeDirectives::register();

        // Register Gates
        Gate::define('has-permission', function ($user, $permission) {
            return $user->hasPermissionTo($permission);
        });

        // Register Gate Integration with AuthorizationManager
        $this->app->make(AuthorizationManager::class)->registerGate();

        // Register middleware
        Route::aliasMiddleware('pm', CheckPermission::class);
        Route::aliasMiddleware('role', CheckRole::class);
        Route::aliasMiddleware('pm.team', SetTeamContext::class);

        // Register event listeners
        $this->registerEventListeners();

        // Load migrations
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations/');
    }

    /**
     * Register event listeners for audit logging.
     */
    protected function registerEventListeners(): void
    {
        if (config('permission-manager.audit.enabled', false)) {
            Event::listen(RoleAssigned::class, [AuditLogger::class, 'handleRoleAssigned']);
            Event::listen(RoleRevoked::class, [AuditLogger::class, 'handleRoleRevoked']);
            Event::listen(PermissionGranted::class, [AuditLogger::class, 'handlePermissionGranted']);
            Event::listen(PermissionRevoked::class, [AuditLogger::class, 'handlePermissionRevoked']);
        }

        if (config('permission-manager.authorization_logging.enabled', false)) {
            Event::listen(AuthorizationDenied::class, [AuthorizationLogger::class, 'handleAuthorizationDenied']);
        }
    }
}