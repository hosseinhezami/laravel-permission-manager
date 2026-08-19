<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Authorization\AuthorizationManager;

class PermissionCheckCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'permission:check
                            {userId : The ID of the user to check}
                            {ability : The ability/permission to check}';

    /**
     * The console command description.
     */
    protected $description = 'Check if a user has a specific permission';

    /**
     * Execute the console command.
     */
    public function handle(AuthorizationManager $manager): int
    {
        $userId = $this->argument('userId');
        $ability = $this->argument('ability');

        $userModel = config('permission-manager.models.user');
        $user = $userModel::find($userId);

        if (!$user) {
            $this->error("User with ID {$userId} not found.");
            return self::FAILURE;
        }

        $result = $manager->check($user, $ability);

        $this->line("User: {$userId}");
        $this->line("Ability: {$ability}");
        $this->line("");

        if ($result->isAllowed()) {
            $this->info("✓ ALLOWED");
        } else {
            $this->error("✗ DENIED");
        }

        $this->line("Reason: " . $result->getReason());
        $this->line("Source: " . ($result->getSource() ?? 'none'));

        return self::SUCCESS;
    }
}