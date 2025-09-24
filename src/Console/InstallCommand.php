<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class InstallCommand extends Command
{
    protected $signature = 'permission-manager:install 
                            {--user-model= : Path to the User model (optional)}
                            {--migrate : Run the migrations after publishing}
                            {--force : Force the operation to run when in production}';
    
    protected $description = 'Install the Permission Manager package';

    public function handle()
    {
        $this->info('Installing Permission Manager..');

        // Publish the configuration file
        $this->publishConfiguration();

        // Publish and run migrations
        $this->publishAndRunMigrations();

        // Ask to add trait to User model
        $this->addTraitToUserModel();

        $this->info('Permission Manager installed successfully.');
    }

    protected function publishConfiguration()
    {
        if (!file_exists(config_path('permission-manager.php'))) {
            $this->call('vendor:publish', [
                '--provider' => 'HosseinHezami\PermissionManager\PermissionManagerServiceProvider',
                '--tag' => 'config'
            ]);
            $this->info('Configuration file published.');
        } else {
            if ($this->confirm('Configuration file already exists. Overwrite?', false)) {
                $this->call('vendor:publish', [
                    '--provider' => 'HosseinHezami\PermissionManager\PermissionManagerServiceProvider',
                    '--tag' => 'config',
                    '--force' => true
                ]);
                $this->info('Configuration file overwritten.');
            } else {
                $this->info('Configuration file skipped.');
            }
        }
    }

    protected function publishAndRunMigrations()
    {
        // Check if migrations have already been published
        $migrationFiles = [
            '2025_09_20_000001_create_roles_table',
            '2025_09_20_000002_create_permissions_table.php', 
            '2025_09_20_000003_create_role_permissions_table.php',
            '2025_09_20_000004_create_user_roles_table.php'
        ];

        $migrationsExist = false;
        foreach ($migrationFiles as $migrationFile) {
            if (file_exists(database_path('migrations/' . $migrationFile))) {
                $migrationsExist = true;
                break;
            }
        }

        if (!$migrationsExist) {
            $this->call('vendor:publish', [
                '--provider' => 'HosseinHezami\PermissionManager\PermissionManagerServiceProvider',
                '--tag' => 'migrations'
            ]);
            $this->info('Migration files published.');
        } else {
            $this->info('Migration files already exist.');
        }

        // Run migrations
        if ($this->option('migrate') || $this->confirm('Do you want to run the migrations now?', true)) {
            $this->call('migrate', [
                '--force' => $this->option('force')
            ]);
            $this->info('Migrations executed successfully.');
        } else {
            $this->info('Migrations skipped. You can run them later with: php artisan migrate');
        }
    }

    protected function addTraitToUserModel()
    {
        if ($this->confirm('Do you want to add the PermissionTrait to your User model?', true)) {
            $userModelPath = $this->option('user-model') ?: app_path('Models/User.php');
            
            if (!File::exists($userModelPath)) {
                // Try alternative paths
                $userModelPath = app_path('User.php');
                
                if (!File::exists($userModelPath)) {
                    $this->error("User model not found at: {$userModelPath}");
                    $this->info('Please manually add the trait to your User model:');
                    $this->info('use HosseinHezami\PermissionManager\Traits\PermissionTrait;');
                    return;
                }
            }

            $this->addTraitToFile($userModelPath);
        }
    }

    protected function addTraitToFile(string $filePath)
    {
        $content = File::get($filePath);

        // Check if trait already exists
        if (str_contains($content, 'use PermissionTrait;') || 
            str_contains($content, 'use HosseinHezami\PermissionManager\Traits\PermissionTrait;')) {
            $this->info('Trait already added to User model.');
            return;
        }

        // Add the use statement for the trait
        $useTrait = 'use HosseinHezami\PermissionManager\Traits\PermissionTrait;';
        
        // Add use statement after the last use statement
        if (preg_match('/^(use .*;)$/m', $content)) {
            $content = preg_replace('/^(use .*;)$/m', "$1\n{$useTrait}", $content, 1);
        } else {
            // Add after namespace if no use statements found
            $content = preg_replace(
                '/^(namespace App\\\Models;|namespace App;)\s*/m',
                "$1\n\n{$useTrait}\n",
                $content
            );
        }

        // Add the use statement for the trait
        // $useTrait = 'use HosseinHezami\PermissionManager\Traits\PermissionTrait;';
        // $content = preg_replace('/^(use .*;)$/m', "$1\n{$useTrait}", $content, 1);

        // Add the trait to the class
        if (str_contains($content, 'use HasFactory, Notifiable;')) {
            $content = str_replace(
                'use HasFactory, Notifiable;',
                'use HasFactory, Notifiable, PermissionTrait;',
                $content
            );
        } elseif (str_contains($content, 'use Notifiable;')) {
            $content = str_replace(
                'use Notifiable;',
                'use Notifiable, PermissionTrait;',
                $content
            );
        } elseif (str_contains($content, 'use HasFactory;')) {
            $content = str_replace(
                'use HasFactory;',
                'use HasFactory, PermissionTrait;',
                $content
            );
        } else {
            // If no common trait pattern is found, add the trait after the class opening
            if (preg_match('/(class User.*?\{)/s', $content, $matches)) {
                $content = str_replace(
                    $matches[1],
                    $matches[1] . "\n    use PermissionTrait;",
                    $content
                );
            }
        }

        File::put($filePath, $content);
        $this->info('Trait added to User model successfully.');
    }
}