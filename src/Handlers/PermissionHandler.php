<?php

namespace HosseinHezami\PermissionManager\Handlers;

use HosseinHezami\PermissionManager\Models\Permission;
use HosseinHezami\PermissionManager\Models\PermissionGroup;
use HosseinHezami\PermissionManager\Models\PermissionSet;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * Handler for permission operations.
 */
class PermissionHandler
{
    /**
     * List all permissions.
     */
    public function list(): Collection
    {
        return Permission::all();
    }

    /**
     * Create permission(s).
     */
    public function create($routes, array $data = []): void
    {
        $routes = is_array($routes) ? $routes : [$routes];
        foreach ($routes as $route) {
            Permission::create(array_merge(['route' => $route], $data));
        }
    }

    /**
     * Delete permission(s).
     */
    public function delete($routes): void
    {
        $routes = is_array($routes) ? $routes : [$routes];
        Permission::whereIn('route', $routes)->delete();
    }

    /**
     * Sync routes to permissions.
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

    /**
     * Get all permission groups.
     */
    public function groups(): Collection
    {
        return PermissionGroup::orderBy('sort_order')->get();
    }

    /**
     * Create a permission group.
     */
    public function createGroup(array $data): PermissionGroup
    {
        return PermissionGroup::createGroup($data);
    }

    /**
     * Delete a permission group.
     */
    public function deleteGroup(string $slug): bool
    {
        $group = PermissionGroup::findBySlug($slug);
        return $group ? $group->delete() : false;
    }

    /**
     * Get all permission sets.
     */
    public function sets(): Collection
    {
        return PermissionSet::all();
    }

    /**
     * Create a permission set.
     */
    public function createSet(array $data): PermissionSet
    {
        return PermissionSet::createSet($data);
    }

    /**
     * Delete a permission set.
     */
    public function deleteSet(string $slug): bool
    {
        $set = PermissionSet::findBySlug($slug);
        return $set ? $set->delete() : false;
    }

    /**
     * Get permissions by group.
     */
    public function getPermissionsByGroup(string $groupSlug): Collection
    {
        $group = PermissionGroup::findBySlug($groupSlug);
        return $group ? $group->permissions : collect();
    }

    /**
     * Get all permissions grouped by group.
     */
    public function getAllGrouped(): Collection
    {
        return $this->groups()->map(function ($group) {
            return [
                'group' => $group,
                'permissions' => $group->permissions,
            ];
        });
    }

    /**
     * Sync routes to permissions with advanced options.
     *
     * @param array $options
     * @return array
     */
    public function syncRoutesWithOptions(array $options = []): array
    {
        $service = app(\HosseinHezami\PermissionManager\Services\RoutePermissionService::class);

        return $service->syncRoutes($options);
    }

    /**
     * Generate CRUD permissions for a resource.
     *
     * @param string $resource
     * @param array $actions
     * @return array
     */
    public function generateResource(string $resource, array $actions = []): array
    {
        $service = app(\HosseinHezami\PermissionManager\Services\RoutePermissionService::class);

        return $service->generateResourcePermissions($resource, $actions);
    }
}