<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use HosseinHezami\PermissionManager\Models\Role;

class RoleExportCommand extends Command
{
    protected $signature = 'role:export {file=roles.json}';

    protected $description = 'Export roles to JSON';

    public function handle()
    {
        $roles = Role::with('permissions')->get()->map(function ($role) {
            return [
                'slug' => $role->slug,
                'name' => $role->name,
                'description' => $role->description,
                'permissions' => $role->permissions->pluck('route'),
            ];
        });

        Storage::disk('local')->put($this->argument('file'), $roles->toJson());

        $this->info('Roles exported to ' . $this->argument('file'));
    }
}