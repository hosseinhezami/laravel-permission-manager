<?php

namespace HosseinHezami\PermissionManager\Handlers;

use HosseinHezami\PermissionManager\Models\Role;
use Illuminate\Support\Collection;

/**
 * Handler for role operations.
 */
class RoleHandler
{
    /**
     * List all roles.
     *
     * @return Collection
     */
    public function list(): Collection
    {
        return Role::all();
    }

    /**
     * Create role.
     *
     * @param array $params ['slug', 'name', 'description?']
     * @return Role
     */
    public function create(array $params): Role
    {
        return Role::create($params);
    }
}