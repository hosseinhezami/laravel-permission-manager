<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Facades\PermissionManager;
use HosseinHezami\PermissionManager\Exceptions\RoleDoesNotExist;

class RoleRevokePermissionCommand extends Command
{
    protected $signature = 'role:revoke-permission {roleSlug} {permissions*}';

    protected $description = 'Revoke permission(s) from role';

    public function handle()
    {
        $roleSlug = $this->argument('roleSlug');
        $permissions = $this->argument('permissions');

        if (count($permissions) === 1 && str_contains($permissions[0], ',')) {
            $permissions = explode(',', $permissions[0]);
            $permissions = array_map('trim', $permissions);
        }
        
        try {
            PermissionManager::role($roleSlug)->revokePermission($permissions);

            $this->info("Permission(s) revoked successfully.");

        } catch (RoleDoesNotExist $e) {
            $this->error($e->getMessage());
            return Command::FAILURE;
        } catch (\Exception $e) {
            $this->error("Error revoking permission: " . $e->getMessage());
            return Command::FAILURE;
        }
        
        return Command::SUCCESS;
    }
}