<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Models\Permission;

class CacheWarmCommand extends Command
{
    protected $signature = 'permission:cache:warm';
    protected $description = 'Warm up the permission cache';

    public function handle(): int
    {
        $this->info("Warming up permission cache...");

        $bar = $this->output->createProgressBar();
        
        // Count total items
        $roleCount = Role::count();
        $permissionCount = Permission::count();
        $userModel = config('permission-manager.models.user');
        $userCount = $userModel::count();
        
        $bar->start($roleCount + $permissionCount + $userCount);

        // Warm role permissions cache
        $roles = Role::with(['permissions', 'inherits.permissions'])->get();
        foreach ($roles as $role) {
            try {
                $role->getAllPermissions();
            } catch (\Throwable $e) {
                $this->newLine();
                $this->warn("  Skipped role {$role->slug}: {$e->getMessage()}");
            }
            $bar->advance();
        }

        // Warm permission list cache
        Permission::all();
        $bar->advance();

        // Warm user permissions cache
        $users = $userModel::all();
        foreach ($users as $user) {
            try {
                if (method_exists($user, 'permissions')) {
                    $user->permissions();
                }
            } catch (\Throwable $e) {
                $this->newLine();
                $this->warn("  Skipped user {$user->id}: {$e->getMessage()}");
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✓ Cache warmed up successfully!");

        return self::SUCCESS;
    }
}