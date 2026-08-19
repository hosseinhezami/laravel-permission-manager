<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Models\Permission;

class RoleImportCommand extends Command
{
    protected $signature = 'role:import {file : The JSON file to import roles from}';
    protected $description = 'Import roles from a JSON file';

    public function handle(): int
    {
        $file = $this->argument('file');
        
        if (!$this->isAbsolutePath($file)) {
            $file = storage_path('app/' . ltrim($file, '/\\'));
        }

        if (!file_exists($file)) {
            $this->error("File not found: {$file}");
            return self::FAILURE;
        }

        $json = file_get_contents($file);
        $data = json_decode($json, true);

        if (!is_array($data)) {
            $this->error("Invalid JSON format in: {$file}");
            return self::FAILURE;
        }

        $imported = 0;
        $updated = 0;

        foreach ($data as $roleData) {
            $role = Role::where('slug', $roleData['slug'])->first();

            if (!$role) {
                $role = Role::create([
                    'name' => $roleData['name'],
                    'slug' => $roleData['slug'],
                    'description' => $roleData['description'] ?? null,
                    'guard_name' => $roleData['guard_name'] ?? 'web',
                ]);
                $imported++;
            } else {
                $role->update([
                    'name' => $roleData['name'],
                    'description' => $roleData['description'] ?? null,
                ]);
                $updated++;
            }

            if (!empty($roleData['permissions'])) {
                foreach ($roleData['permissions'] as $route) {
                    if (!Permission::where('route', $route)->exists()) {
                        Permission::create(['route' => $route]);
                    }
                }
                $role->assignPermission($roleData['permissions']);
            }
        }

        $this->info("✓ Imported: {$imported}, Updated: {$updated}");

        return self::SUCCESS;
    }

    protected function isAbsolutePath(string $path): bool
    {
        if (preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) return true;
        if (str_starts_with($path, '/') || str_starts_with($path, '~')) return true;
        return false;
    }
}