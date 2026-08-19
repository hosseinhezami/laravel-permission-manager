<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Authorization\AuthorizationManager;

class PermissionWhyCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'permission:why
                            {userId : The ID of the user to check}
                            {ability : The ability/permission to check}';

    /**
     * The console command description.
     */
    protected $description = 'Explain why a user is allowed or denied a specific permission';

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

        $this->newLine();
        $this->line("┌─────────────────────────────────────────────────┐");
        $this->line("│  Permission Decision Explanation                │");
        $this->line("└─────────────────────────────────────────────────┘");
        $this->newLine();

        $this->line("  User:    <info>{$userId}</info>");
        $this->line("  Ability: <info>{$ability}</info>");
        $this->newLine();

        if ($result->isAllowed()) {
            $this->info("  ✓ ALLOWED");
        } else {
            $this->error("  ✗ DENIED");
        }

        $this->newLine();
        $this->line("  Reason:  <comment>" . $result->getReason() . "</comment>");
        $this->line("  Source:  <comment>" . ($result->getSource() ?? 'none') . "</comment>");

        $metadata = $result->getMetadata();

        if (!empty($metadata)) {
            $this->newLine();
            $this->line("  Details:");

            foreach ($metadata as $key => $value) {
                if (is_array($value)) {
                    $value = json_encode($value);
                }
                $this->line("    - {$key}: {$value}");
            }
        }

        $this->newLine();

        return self::SUCCESS;
    }
}