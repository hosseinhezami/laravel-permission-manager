<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PermissionPruneCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'permission:prune
                            {--days=30 : Number of days to keep expired records}
                            {--dry-run : Show what would be deleted without deleting}';

    /**
     * The console command description.
     */
    protected $description = 'Prune expired permissions and roles';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = $this->option('days');
        $dryRun = $this->option('dry-run');

        $cutoffDate = now()->subDays($days);

        // Count expired user permissions
        $expiredPermissions = DB::table('user_permissions')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $cutoffDate)
            ->count();

        // Count expired user roles
        $expiredRoles = DB::table('user_roles')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $cutoffDate)
            ->count();

        $this->info("Found {$expiredPermissions} expired permission(s) and {$expiredRoles} expired role(s).");

        if ($dryRun) {
            $this->warn("Dry run mode: No records will be deleted.");
            return self::SUCCESS;
        }

        // Delete expired permissions
        DB::table('user_permissions')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $cutoffDate)
            ->delete();

        // Delete expired roles
        DB::table('user_roles')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $cutoffDate)
            ->delete();

        $this->info("Pruned {$expiredPermissions} expired permission(s) and {$expiredRoles} expired role(s).");

        return self::SUCCESS;
    }
}