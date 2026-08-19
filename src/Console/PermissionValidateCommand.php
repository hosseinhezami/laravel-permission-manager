<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Models\Permission;
use HosseinHezami\PermissionManager\Models\Role;

class PermissionValidateCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'permission:validate';

    /**
     * The console command description.
     */
    protected $description = 'Validate permission and role configurations';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("Validating permission configurations...");
        $this->newLine();

        $errors = [];
        $warnings = [];

        // Validate permission routes
        $permissions = Permission::all();

        foreach ($permissions as $permission) {
            // Check for empty routes
            if (empty($permission->route)) {
                $errors[] = "Permission ID {$permission->id} has an empty route";
                continue;
            }

            // Check for invalid wildcard patterns
            if (str_contains($permission->route, '**')) {
                $warnings[] = "Permission '{$permission->route}' contains invalid wildcard '**'";
            }
        }

        // Validate roles
        $roles = Role::all();

        foreach ($roles as $role) {
            // Check for empty slugs
            if (empty($role->slug)) {
                $errors[] = "Role ID {$role->id} has an empty slug";
            }

            // Check for empty names
            if (empty($role->name)) {
                $warnings[] = "Role '{$role->slug}' has an empty name";
            }
        }

        // Display results
        if (!empty($errors)) {
            $this->error("Errors found:");
            foreach ($errors as $error) {
                $this->line("  ✗ {$error}");
            }
            $this->newLine();
        }

        if (!empty($warnings)) {
            $this->warn("Warnings:");
            foreach ($warnings as $warning) {
                $this->line("  ⚠ {$warning}");
            }
            $this->newLine();
        }

        if (empty($errors) && empty($warnings)) {
            $this->info("✓ All configurations are valid!");
            return self::SUCCESS;
        }

        if (!empty($errors)) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}