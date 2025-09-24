<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Models\Permission;

class RoleImportCommand extends Command
{
    protected $signature = 'role:import {file}';

    protected $description = 'Import roles from JSON';

    public function handle()
    {
        $json = Storage::disk('local')->get($this->argument('file'));
        $data = json_decode($json, true);

        foreach ($data as $item) {
            $role = Role::updateOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name'], 'description' => $item['description'] ?? null]
            );
            $permissions = collect($item['permissions'] ?? [])->map(function ($route) {
                return Permission::firstOrCreate(['route' => $route])->id;
            });
            $role->permissions()->sync($permissions);
        }

        $this->info('Roles imported.');
    }
}