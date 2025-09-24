<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Models\Role;
use HosseinHezami\PermissionManager\Exceptions\RoleAlreadyExists;

class RoleCreateCommand extends Command
{
    protected $signature = 'role:create {slug} {name} {description?}';

    protected $description = 'Create a new role';

    public function handle()
    {
        $slug = $this->argument('slug');
        $name = $this->argument('name');
        $description = $this->argument('description');

        try {
            $role = Role::create([
                'slug' => $slug,
                'name' => $name,
                'description' => $description,
            ]);

            $this->info("Role '$slug' created successfully.");

        } catch (RoleAlreadyExists $e) {
            $this->error($e->getMessage());
            return Command::FAILURE;
        } catch (\Exception $e) {
            $this->error("Error creating role: " . $e->getMessage());
            return Command::FAILURE;
        }
        
        return Command::SUCCESS;
    }
}