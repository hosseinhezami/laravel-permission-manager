<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Services\RoutePermissionService;

class PermissionGenerateResourceCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'permission:generate-resource
                            {resource : The resource name (e.g., users, posts)}
                            {--actions= : Comma-separated list of actions (default: view,create,update,delete)}';

    /**
     * The console command description.
     */
    protected $description = 'Generate CRUD permissions for a resource';

    /**
     * Execute the console command.
     */
    public function handle(RoutePermissionService $service): int
    {
        $resource = $this->argument('resource');
        $actions = $this->option('actions')
            ? explode(',', $this->option('actions'))
            : [];

        $created = $service->generateResourcePermissions($resource, $actions);

        if (empty($created)) {
            $this->warn("No new permissions created for '{$resource}'. They may already exist.");
            return self::SUCCESS;
        }

        $this->info("Created " . count($created) . " permissions for '{$resource}':");

        foreach ($created as $route) {
            $this->line("  - {$route}");
        }

        return self::SUCCESS;
    }
}