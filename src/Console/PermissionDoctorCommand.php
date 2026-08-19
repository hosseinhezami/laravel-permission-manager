<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Models\Permission;

class PermissionDoctorCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'permission:doctor
                            {--fix : Automatically fix detected issues}';

    /**
     * The console command description.
     */
    protected $description = 'Check the permission system for common issues and inconsistencies';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("Running permission system diagnostics...");
        $this->newLine();

        $issues = [];

        // Check 1: Orphan permissions (permissions not assigned to any role)
        $orphanPermissions = Permission::doesntHave('roles')->count();
        if ($orphanPermissions > 0) {
            $issues[] = [
                'type' => 'warning',
                'message' => "{$orphanPermissions} orphan permission(s) not assigned to any role",
            ];
        }

        // Check 2: Orphan roles (roles not assigned to any user)
        $orphanRoles = Role::doesntHave('users')->count();
        if ($orphanRoles > 0) {
            $issues[] = [
                'type' => 'info',
                'message' => "{$orphanRoles} role(s) not assigned to any user",
            ];
        }

        // Check 3: Cyclic role inheritance
        $cyclicInheritance = $this->checkCyclicInheritance();
        if (!empty($cyclicInheritance)) {
            $issues[] = [
                'type' => 'error',
                'message' => "Cyclic role inheritance detected: " . implode(', ', $cyclicInheritance),
            ];
        }

        // Check 4: Duplicate permissions
        $duplicatePermissions = Permission::select('route')
            ->groupBy('route')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('route')
            ->toArray();

        if (!empty($duplicatePermissions)) {
            $issues[] = [
                'type' => 'error',
                'message' => "Duplicate permissions: " . implode(', ', $duplicatePermissions),
            ];
        }

        // Check 5: Duplicate roles
        $duplicateRoles = Role::select('slug')
            ->groupBy('slug')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('slug')
            ->toArray();

        if (!empty($duplicateRoles)) {
            $issues[] = [
                'type' => 'error',
                'message' => "Duplicate roles: " . implode(', ', $duplicateRoles),
            ];
        }

        // Check 6: Expired permissions
        $expiredPermissions = DB::table('user_permissions')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->count();

        if ($expiredPermissions > 0) {
            $issues[] = [
                'type' => 'info',
                'message' => "{$expiredPermissions} expired direct permission(s) can be pruned",
            ];
        }

        // Check 7: Expired roles
        $expiredRoles = DB::table('user_roles')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->count();

        if ($expiredRoles > 0) {
            $issues[] = [
                'type' => 'info',
                'message' => "{$expiredRoles} expired role assignment(s) can be pruned",
            ];
        }

        // Display results
        if (empty($issues)) {
            $this->info("✓ No issues detected. System is healthy!");
            return self::SUCCESS;
        }

        foreach ($issues as $issue) {
            $type = $issue['type'];
            $message = $issue['message'];

            switch ($type) {
                case 'error':
                    $this->error("  ✗ {$message}");
                    break;
                case 'warning':
                    $this->warn("  ⚠ {$message}");
                    break;
                case 'info':
                default:
                    $this->line("  ℹ {$message}");
                    break;
            }
        }

        $this->newLine();

        $errorCount = count(array_filter($issues, fn($i) => $i['type'] === 'error'));

        if ($errorCount > 0) {
            $this->error("Found {$errorCount} error(s) that need attention.");
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Check for cyclic role inheritance.
     *
     * @return array
     */
    protected function checkCyclicInheritance(): array
    {
        $cycles = [];
        $roles = Role::with('inherits')->get();

        foreach ($roles as $role) {
            $visited = [];
            $current = $role;

            while ($current) {
                if (in_array($current->id, $visited)) {
                    $cycles[] = $role->slug;
                    break;
                }

                $visited[] = $current->id;

                $current = $current->inherits->first();
            }
        }

        return array_unique($cycles);
    }
}