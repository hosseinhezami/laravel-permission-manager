<?php

namespace HosseinHezami\PermissionManager\Tests;

use HosseinHezami\PermissionManager\PermissionManagerServiceProvider;
use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Models\Permission;
use HosseinHezami\PermissionManager\Models\Team;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    use RefreshDatabase;

    /**
     * Setup the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__ . '/migrations');
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->artisan('migrate', ['--database' => 'testing_sqlite'])->run();
    }
    
    /**
     * Get package providers.
     *
     * @param \Illuminate\Foundation\Application $app
     * @return array
     */
    protected function getPackageProviders($app): array
    {
        return [
            PermissionManagerServiceProvider::class,
        ];
    }

    /**
     * Define environment setup.
     * This ensures tests run against an isolated in-memory SQLite database.
     *
     * @param \Illuminate\Foundation\Application $app
     * @return void
     */
    protected function defineEnvironment($app): void
    {
        // Use in-memory SQLite database (completely isolated from production)
        $app['config']->set('database.default', 'testing_sqlite');
        $app['config']->set('database.connections.testing_sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        // Use array cache driver for testing (no external cache dependency)
        $app['config']->set('cache.default', 'array');

        // Set default auth guard
        $app['config']->set('auth.defaults.guard', 'web');

        // Set package config
        $app['config']->set('permission-manager.models.user', User::class);
        $app['config']->set('permission-manager.audit.enabled', false);
        $app['config']->set('permission-manager.authorization_logging.enabled', false);
        $app['config']->set('permission-manager.cache.use_tags', false);
    }

    /**
     * Create a test user.
     *
     * @param array $attributes
     * @return \HosseinHezami\PermissionManager\Tests\User
     */
    protected function createUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User ' . uniqid(),
            'email' => 'user_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ], $attributes));
    }

    /**
     * Create a role.
     *
     * @param string $slug
     * @param array $attributes
     * @return Role
     */
    protected function createRole(string $slug, array $attributes = []): Role
    {
        return Role::create(array_merge([
            'name' => ucfirst($slug),
            'slug' => $slug,
        ], $attributes));
    }

    /**
     * Create a permission.
     *
     * @param string $route
     * @param array $attributes
     * @return Permission
     */
    protected function createPermission(string $route, array $attributes = []): Permission
    {
        return Permission::create(array_merge([
            'route' => $route,
        ], $attributes));
    }

    /**
     * Create a team.
     *
     * @param string $slug
     * @param array $attributes
     * @return Team
     */
    protected function createTeam(string $slug, array $attributes = []): Team
    {
        return Team::create(array_merge([
            'name' => ucfirst($slug),
            'slug' => $slug,
        ], $attributes));
    }
}