<?php

namespace HosseinHezami\PermissionManager\Console;

use Illuminate\Console\Command;
use HosseinHezami\PermissionManager\Authorization\AuthorizationManager;

class PermissionExplainCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'permission:explain
                            {userId : The ID of the user}
                            {ability : The ability to explain}
                            {--json : Output as JSON}';

    /**
     * The console command description.
     */
    protected $description = 'Get detailed explanation of a permission check result';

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

        $explanation = [
            'allowed' => $result->isAllowed(),
            'ability' => $ability,
            'reason' => $result->getReason(),
            'source' => $result->getSource(),
            'metadata' => $result->getMetadata(),
            'user' => [
                'id' => $user->id,
                'roles' => $user->roles->pluck('slug')->toArray(),
                'direct_permissions' => $user->directPermissions->pluck('route')->toArray(),
            ],
        ];

        if ($this->option('json')) {
            $this->line(json_encode($explanation, JSON_PRETTY_PRINT));
        } else {
            $this->displayFormatted($explanation);
        }

        return self::SUCCESS;
    }

    /**
     * Display formatted explanation.
     */
    protected function displayFormatted(array $explanation): void
    {
        $this->newLine();

        $status = $explanation['allowed'] ? '<info>ALLOWED</info>' : '<error>DENIED</error>';
        $this->line("  Status: {$status}");
        $this->line("  Ability: <comment>{$explanation['ability']}</comment>");
        $this->line("  Reason: {$explanation['reason']}");
        $this->line("  Source: {$explanation['source']}");

        $this->newLine();
        $this->line("  User Roles:");

        foreach ($explanation['user']['roles'] as $role) {
            $this->line("    - {$role}");
        }

        if (!empty($explanation['user']['direct_permissions'])) {
            $this->newLine();
            $this->line("  Direct Permissions:");

            foreach ($explanation['user']['direct_permissions'] as $permission) {
                $this->line("    - {$permission}");
            }
        }

        $this->newLine();
    }
}