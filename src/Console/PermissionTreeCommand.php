<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Models\Role;

class PermissionTreeCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'permission:tree
                            {--role= : Only show tree for a specific role}';

    /**
     * The console command description.
     */
    protected $description = 'Display the role hierarchy as a tree';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $roleSlug = $this->option('role');

        if ($roleSlug) {
            $role = Role::findBySlug($roleSlug);
            $this->displayRoleTree($role, 0);
        } else {
            $this->displayAllRoles();
        }

        return self::SUCCESS;
    }

    /**
     * Display all roles grouped by hierarchy.
     */
    protected function displayAllRoles(): void
    {
        $roles = Role::with('inherits', 'permissions')->get();

        // Find root roles (roles that don't inherit from anyone)
        $childRoleIds = Role::has('inherits')->pluck('id')->toArray();
        $rootRoles = $roles->whereNotIn('id', $childRoleIds);

        $this->info("Role Hierarchy Tree:");
        $this->newLine();

        foreach ($rootRoles as $role) {
            $this->displayRoleTree($role, 0);
        }
    }

    /**
     * Display a role tree recursively.
     */
    protected function displayRoleTree(Role $role, int $depth): void
    {
        $indent = str_repeat('    ', $depth);
        $prefix = $depth > 0 ? '└── ' : '';

        $permissionCount = $role->permissions->count();
        $this->line("{$indent}{$prefix}<info>{$role->slug}</info> <comment>({$permissionCount} permissions)</comment>");

        // Display permissions
        foreach ($role->permissions as $permission) {
            $this->line("{$indent}    • {$permission->route}");
        }

        // Display children (roles that inherit from this role)
        foreach ($role->children as $child) {
            $this->displayRoleTree($child, $depth + 1);
        }
    }
}