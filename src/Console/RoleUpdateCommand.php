<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Exceptions\RoleDoesNotExist;

class RoleUpdateCommand extends Command
{
    protected $signature = 'role:update {slug} {name?} {description?}';

    protected $description = 'Update a role';

    public function handle()
    {
        $slug = $this->argument('slug');
        $name = $this->argument('name');
        $description = $this->argument('description');
        
        try {
            $role = Role::findBySlug($slug);
            if ($name) {
                $role->name = $name;
            }
            if ($description) {
                $role->description = $description;
            }
            $role->save();

            $this->info("Role '$slug' updated successfully.");

        } catch (RoleDoesNotExist $e) {
            $this->error($e->getMessage());
            return Command::FAILURE;
        } catch (\Exception $e) {
            $this->error("Error updating role: " . $e->getMessage());
            return Command::FAILURE;
        }
        
        return Command::SUCCESS;
    }
}