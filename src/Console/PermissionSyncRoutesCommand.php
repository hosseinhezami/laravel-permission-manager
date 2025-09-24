<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Facades\PermissionManager;

class PermissionSyncRoutesCommand extends Command
{
    protected $signature = 'permission:sync-routes';

    protected $description = 'Sync routes to permissions';

    public function handle()
    {
        PermissionManager::permissions()->sync();
        $this->info('Routes synced.');
    }
}