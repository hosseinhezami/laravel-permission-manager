<?php

namespace HosseinHezami\PermissionManager\Handlers;

use HosseinHezami\PermissionManager\Models\Permission;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * Handler for permission operations.
 */
class PermissionHandler
{
    /**
     * List all permissions.
     *
     * @return Collection
     */
    public function list(): Collection
    {
        return Permission::all();
    }

    /**
     * Create permission(s).
     *
     * @param string|array $routes
     * @return void
     */
    public function create($routes): void
    {
        $routes = is_array($routes) ? $routes : [$routes];
        foreach ($routes as $route) {
            Permission::create(['route' => $route]);
        }
    }

    /**
     * Delete permission(s).
     *
     * @param string|array $routes
     * @return void
     */
    public function delete($routes): void
    {
        $routes = is_array($routes) ? $routes : [$routes];
        Permission::whereIn('route', $routes)->delete();
    }

    /**
     * Sync routes to permissions.
     *
     * @return void
     */
    public function sync(): void
    {
        $routes = RouteFacade::getRoutes();
        foreach ($routes as $route) {
            $name = $route->getName();
            if ($name && !Permission::where('route', $name)->exists()) {
                Permission::create(['route' => $name]);
            }
        }
    }
}