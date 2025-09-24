<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Facades\PermissionManager;

class UserRevokeRoleCommand extends Command
{
    protected $signature = 'user:revoke-role {user_id} {roles*}';

    protected $description = 'Revoke role(s) from user';

    public function handle()
    {
        $userId = $this->argument('user_id');
        $roles = $this->argument('roles');

        if (count($roles) === 1 && str_contains($roles[0], ',')) {
            $roles = explode(',', $roles[0]);
            $roles = array_map('trim', $roles);
        }

        try {
            PermissionManager::user($userId)->revokeRole($roles);

            $this->info("Role(s) revoked successfully.");

        } catch (\Exception $e) {
            $this->error("Error revoking role: " . $e->getMessage());
            return Command::FAILURE;
        }
        
        return Command::SUCCESS;
    }
}