<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Facades\PermissionManager;

class UserAssignRoleCommand extends Command
{
    protected $signature = 'user:assign-role {user_id} {roles*}';

    protected $description = 'Assign role(s) to user';

    public function handle()
    {
        $userId = $this->argument('user_id');
        $roles = $this->argument('roles');

        if (count($roles) === 1 && str_contains($roles[0], ',')) {
            $roles = explode(',', $roles[0]);
            $roles = array_map('trim', $roles);
        }

        try {
            PermissionManager::user($userId)->assignRole($roles);

            $this->info("Role(s) assigned successfully.");

        } catch (\Exception $e) {
            $this->error("Error assigning role: " . $e->getMessage());
            return Command::FAILURE;
        }
        
        return Command::SUCCESS;
    }
}