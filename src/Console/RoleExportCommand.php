<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Models\Role;

class RoleExportCommand extends Command
{
    protected $signature = 'role:export {file : The file path to export roles to (JSON)}';
    protected $description = 'Export all roles to a JSON file';

    public function handle(): int
    {
        $file = $this->argument('file');
        
        if (!$this->isAbsolutePath($file)) {
            $file = storage_path('app/' . ltrim($file, '/\\'));
        }

        $directory = dirname($file);
        
        if (!is_dir($directory)) {
            if (!mkdir($directory, 0755, true) && !is_dir($directory)) {
                $this->error("Unable to create directory: {$directory}");
                return self::FAILURE;
            }
        }

        $roles = Role::with('permissions')->get();
        
        $data = $roles->map(function ($role) {
            return [
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'guard_name' => $role->guard_name ?? 'web',
                'permissions' => $role->permissions->pluck('route')->toArray(),
            ];
        });

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        if (file_put_contents($file, $json) === false) {
            $this->error("Unable to write to file: {$file}");
            return self::FAILURE;
        }

        $this->info("✓ Exported {$roles->count()} roles to: {$file}");

        return self::SUCCESS;
    }

    /**
     * Check if a path is absolute.
     */
    protected function isAbsolutePath(string $path): bool
    {
        // Windows: C:\ or C:/
        if (preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) {
            return true;
        }
        
        // Unix: / or ~
        if (str_starts_with($path, '/') || str_starts_with($path, '~')) {
            return true;
        }
        
        return false;
    }
}