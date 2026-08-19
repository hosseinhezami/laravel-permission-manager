<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Services\RoutePermissionService;

class PermissionSyncRoutesCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'permission:sync-routes
                            {--strategy=route-name : Strategy for generating permissions (route-name, controller-action, resource-action)}
                            {--prefix= : Only sync routes with this prefix}';

    /**
     * The console command description.
     */
    protected $description = 'Synchronize application routes with permissions table';

    /**
     * Execute the console command.
     */
    public function handle(RoutePermissionService $service): int
    {
        $options = [
            'strategy' => $this->option('strategy'),
            'prefix' => $this->option('prefix'),
        ];

        $this->info('Syncing routes with permissions...');

        $result = $service->syncRoutes($options);

        $this->info("Sync complete!");
        $this->line("  Created: {$result['created']}");
        $this->line("  Skipped: {$result['skipped']}");
        $this->line("  Total routes: {$result['total']}");

        return self::SUCCESS;
    }
}