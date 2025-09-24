<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Exceptions\RoleDoesNotExist;

class RoleDeleteCommand extends Command
{
    protected $signature = 'role:delete {slug}';

    protected $description = 'Delete a role';

    public function handle()
    {
        $slug = $this->argument('slug');

        try {
            $role = Role::findBySlug($slug);
            $role->delete();

            $this->info("Role '$slug' deleted successfully.");

        } catch (RoleDoesNotExist $e) {
            $this->error($e->getMessage());
            return Command::FAILURE;
        } catch (\Exception $e) {
            $this->error("Error deleting role: " . $e->getMessage());
            return Command::FAILURE;
        }
        
        return Command::SUCCESS;
    }
}