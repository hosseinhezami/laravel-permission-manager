<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Models\Role;

class RoleListCommand extends Command
{
    protected $signature = 'roles:list';

    protected $description = 'List all roles';

    public function handle()
    {
        $roles = Role::all(['id', 'slug', 'name', 'description']);
        if ($roles->isEmpty()) {
            $this->info('No roles found.');
            return;
        }
        $this->table(['ID', 'Slug', 'Name', 'Description'], $roles);
    }
}