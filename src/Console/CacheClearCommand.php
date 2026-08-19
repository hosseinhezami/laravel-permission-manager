<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Services\CacheService;

class CacheClearCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'permission:cache:clear
                            {--user= : Clear cache for a specific user}
                            {--role= : Clear cache for a specific role}';

    /**
     * The console command description.
     */
    protected $description = 'Clear the permission cache';

    /**
     * Execute the console command.
     */
    public function handle(CacheService $cacheService): int
    {
        $userId = $this->option('user');
        $roleId = $this->option('role');

        if ($userId) {
            $cacheService->flushUser((int) $userId);
            $this->info("Cache cleared for user {$userId}.");
        } elseif ($roleId) {
            $cacheService->flushRole((int) $roleId);
            $this->info("Cache cleared for role {$roleId}.");
        } else {
            $cacheService->flushAll();
            $this->info("All permission cache cleared.");
        }

        return self::SUCCESS;
    }
}