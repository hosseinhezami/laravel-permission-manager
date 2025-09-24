<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Models\Permission;

class PermissionListCommand extends Command
{
    protected $signature = 'permissions:list';

    protected $description = 'List all permissions';

    public function handle()
    {
        $permissions = Permission::all(['id', 'route']);
        if ($permissions->isEmpty()) {
            $this->info('No permissions found.');
            return;
        }
        $this->table(['ID', 'Route'], $permissions);
    }
}