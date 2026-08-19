<?php

namespace HosseinHezami\PermissionManager\Authorization;

use HosseinHezami\PermissionManager\Models\PermissionCondition;
use HosseinHezami\PermissionManager\Support\TeamContext;

/**
 * Builds and resolves the authorization context for condition evaluation.
 */
class ContextResolver
{
    protected ConditionEvaluator $evaluator;
    protected TeamContext $teamContext;

    public function __construct(ConditionEvaluator $evaluator, TeamContext $teamContext)
    {
        $this->evaluator = $evaluator;
        $this->teamContext = $teamContext;
    }

    /**
     * Build the authorization context.
     *
     * @param mixed $user The authenticated user
     * @param mixed $resource The resource being accessed (optional)
     * @param array $additionalContext Additional context data (optional)
     * @return array
     */
    public function build($user, $resource = null, array $additionalContext = []): array
    {
        return [
            'user' => $user,
            'resource' => $resource,
            'context' => array_merge($additionalContext, [
                'team_id' => $this->teamContext->getTeamId(),
                'now' => now(),
            ]),
        ];
    }

    /**
     * Evaluate all active conditions for a permission.
     *
     * @param \HosseinHezami\PermissionManager\Models\Permission $permission
     * @param array $context
     * @return bool True if all conditions pass (or no conditions exist)
     */
    public function evaluateConditions($permission, array $context): bool
    {
        $conditions = $permission->activeConditions()->get();

        // If no conditions, permission is granted (conditions are optional)
        if ($conditions->isEmpty()) {
            return true;
        }

        // All conditions must pass
        foreach ($conditions as $condition) {
            if (!$this->evaluator->evaluate($condition->conditions, $context)) {
                return false;
            }
        }

        return true;
    }
}