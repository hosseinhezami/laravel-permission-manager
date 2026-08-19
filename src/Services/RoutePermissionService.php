<?php

namespace HosseinHezami\PermissionManager\Services;

use Illuminate\Support\Facades\Route as RouteFacade;
use HosseinHezami\PermissionManager\Models\Permission;

/**
 * Service for synchronizing routes with permissions.
 * Extracts metadata from routes and creates permissions.
 */
class RoutePermissionService
{
    /**
     * Sync all routes with permissions.
     *
     * @param array $options Sync options
     * @return array Summary of created/updated permissions
     */
    public function syncRoutes(array $options = []): array
    {
        $strategy = $options['strategy'] ?? config('permission-manager.route_sync.strategy', 'route-name');
        $prefix = $options['prefix'] ?? null;

        $routes = RouteFacade::getRoutes();
        $created = 0;
        $skipped = 0;

        foreach ($routes as $route) {
            $permissionData = $this->extractPermissionData($route, $strategy);

            if ($permissionData === null) {
                $skipped++;
                continue;
            }

            // Apply prefix filter if specified
            if ($prefix && !str_starts_with($permissionData['route'], $prefix)) {
                $skipped++;
                continue;
            }

            // Check if permission already exists
            if (Permission::where('route', $permissionData['route'])->exists()) {
                $skipped++;
                continue;
            }

            Permission::create($permissionData);
            $created++;
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'total' => count($routes),
        ];
    }

    /**
     * Extract permission data from a route.
     *
     * @param mixed $route
     * @param string $strategy
     * @return array|null
     */
    protected function extractPermissionData($route, string $strategy): ?array
    {
        $name = $route->getName();

        if (!$name) {
            return null;
        }

        $data = [
            'route' => $name,
            'name' => $this->generateHumanName($name),
            'slug' => $name,
            'guard_name' => config('auth.defaults.guard', 'web'),
        ];

        // Extract metadata based on strategy
        switch ($strategy) {
            case 'controller-action':
                $data = array_merge($data, $this->extractFromControllerAction($route));
                break;

            case 'resource-action':
                $data = array_merge($data, $this->extractFromResourceAction($route));
                break;

            case 'route-name':
            default:
                $data = array_merge($data, $this->extractFromRouteName($route, $name));
                break;
        }

        // Add URI and methods metadata
        $data['metadata'] = json_encode([
            'uri' => $route->uri(),
            'methods' => $route->methods(),
            'controller' => $this->getControllerString($route),
        ]);

        return $data;
    }

    /**
     * Extract resource and action from route name.
     *
     * @param mixed $route
     * @param string $name
     * @return array
     */
    protected function extractFromRouteName($route, string $name): array
    {
        // Parse "admin.users.update" into resource and action
        $parts = explode('.', $name);

        if (count($parts) >= 2) {
            $action = end($parts);
            $resourceParts = array_slice($parts, 0, -1);
            $resource = implode('.', $resourceParts);

            return [
                'resource' => $resource,
                'action' => $action,
            ];
        }

        return [];
    }

    /**
     * Extract resource and action from controller action.
     *
     * @param mixed $route
     * @return array
     */
    protected function extractFromControllerAction($route): array
    {
        $action = $route->getActionName();

        if ($action === 'Closure') {
            return [];
        }

        // Parse "App\Http\Controllers\UserController@update"
        if (str_contains($action, '@')) {
            [$controller, $method] = explode('@', $action);

            // Extract resource from controller name
            $controllerName = class_basename($controller);
            $resource = str_replace('Controller', '', $controllerName);
            $resource = \Illuminate\Support\Str::snake($resource);

            return [
                'resource' => $resource,
                'action' => $method,
            ];
        }

        return [];
    }

    /**
     * Extract resource and action using resource controller conventions.
     *
     * @param mixed $route
     * @return array
     */
    protected function extractFromResourceAction($route): array
    {
        $data = $this->extractFromControllerAction($route);

        // Map common resource methods to actions
        $methodMap = [
            'index' => 'view',
            'show' => 'view',
            'create' => 'create',
            'store' => 'create',
            'edit' => 'update',
            'update' => 'update',
            'destroy' => 'delete',
        ];

        if (isset($data['action']) && isset($methodMap[$data['action']])) {
            $data['action'] = $methodMap[$data['action']];
        }

        return $data;
    }

    /**
     * Generate a human-readable name from a route name.
     *
     * @param string $name
     * @return string
     */
    protected function generateHumanName(string $name): string
    {
        $parts = explode('.', $name);
        $lastPart = end($parts);

        return \Illuminate\Support\Str::title(str_replace(['-', '_'], ' ', $lastPart));
    }

    /**
     * Get the controller string from a route.
     *
     * @param mixed $route
     * @return string|null
     */
    protected function getControllerString($route): ?string
    {
        $action = $route->getActionName();

        return $action === 'Closure' ? null : $action;
    }

    /**
     * Generate CRUD permissions for a resource.
     *
     * @param string $resource Resource name (e.g., "users")
     * @param array $actions Actions to generate
     * @return array Created permission routes
     */
    public function generateResourcePermissions(string $resource, array $actions = []): array
    {
        $defaultActions = ['view', 'create', 'update', 'delete'];
        $actions = !empty($actions) ? $actions : $defaultActions;

        $created = [];

        foreach ($actions as $action) {
            $route = "{$resource}.{$action}";

            if (!Permission::where('route', $route)->exists()) {
                Permission::create([
                    'route' => $route,
                    'name' => \Illuminate\Support\Str::title($action) . ' ' . \Illuminate\Support\Str::title($resource),
                    'slug' => $route,
                    'resource' => $resource,
                    'action' => $action,
                    'guard_name' => config('auth.defaults.guard', 'web'),
                ]);

                $created[] = $route;
            }
        }

        return $created;
    }
}