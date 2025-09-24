<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Facades\PermissionManager;
use HosseinHezami\PermissionManager\Exceptions\PermissionAlreadyExists;

class PermissionCreateCommand extends Command
{
    protected $signature = 'permission:create {routes*}';

    protected $description = 'Create permission(s)';

    public function handle()
    {
        $routes = $this->argument('routes');

        if (count($routes) === 1 && str_contains($routes[0], ',')) {
            $routes = explode(',', $routes[0]);
            $routes = array_map('trim', $routes);
        }
        
        try {
            PermissionManager::permissions()->create($routes);
            
            $this->info("Permission(s) created successfully.");

        } catch (PermissionAlreadyExists $e) {
            $this->error($e->getMessage());
            return Command::FAILURE;
        } catch (\Exception $e) {
            $this->error("Error creating permission: " . $e->getMessage());
            return Command::FAILURE;
        }
        
        return Command::SUCCESS;
    }
}