<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Facades\PermissionManager;
use HosseinHezami\PermissionManager\Exceptions\PermissionDoesNotExist;

class PermissionDeleteCommand extends Command
{
    protected $signature = 'permission:delete {routes*}';

    protected $description = 'Delete permission(s)';

    public function handle()
    {
        $routes = $this->argument('routes');
        
        if (count($routes) === 1 && str_contains($routes[0], ',')) {
            $routes = explode(',', $routes[0]);
            $routes = array_map('trim', $routes);
        }

        try {
            PermissionManager::permissions()->delete($routes);
            
            $this->info("Permission(s) deleted successfully.");

        } catch (PermissionDoesNotExist $e) {
            $this->error($e->getMessage());
            return Command::FAILURE;
        } catch (\Exception $e) {
            $this->error("Error deleting permission: " . $e->getMessage());
            return Command::FAILURE;
        }
        
        return Command::SUCCESS;
    }
}