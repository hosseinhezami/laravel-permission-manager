<?php

namespace HosseinHezami\PermissionManager\Authorization;

/**
 * Evaluates condition rules against a context.
 *
 * Condition format:
 * {
 *   "all": [ ...conditions ]   // AND logic
 *   "any": [ ...conditions ]   // OR logic
 *   "not": { ...condition }    // NOT logic
 * }
 *
 * Leaf condition format:
 * {
 *   "field": "user.id",
 *   "operator": "=",
 *   "value": "resource.owner_id"
 * }
 *
 * Field references use "source.attribute" format where source is:
 * - user: the authenticated user
 * - resource: the resource being accessed
 * - context: additional context data
 */
class ConditionEvaluator
{
    /**
     * Whitelist of allowed operators.
     */
    protected array $allowedOperators = [
        '=', '==', '!=', '!==',
        '>', '>=', '<', '<=',
        'in', 'not_in',
        'contains', 'starts_with', 'ends_with',
        'exists', 'not_exists',
    ];

    /**
     * Evaluate a condition rule against a context.
     *
     * @param array $condition The condition rule
     * @param array $context The context ['user' => ..., 'resource' => ..., 'context' => ...]
     * @return bool
     */
    public function evaluate(array $condition, array $context): bool
    {
        // Handle "all" (AND) logic
        if (isset($condition['all'])) {
            return $this->evaluateAll($condition['all'], $context);
        }

        // Handle "any" (OR) logic
        if (isset($condition['any'])) {
            return $this->evaluateAny($condition['any'], $context);
        }

        // Handle "not" logic
        if (isset($condition['not'])) {
            return !$this->evaluate($condition['not'], $context);
        }

        // Handle leaf condition
        return $this->evaluateLeaf($condition, $context);
    }

    /**
     * Evaluate ALL conditions (AND logic).
     */
    protected function evaluateAll(array $conditions, array $context): bool
    {
        foreach ($conditions as $condition) {
            if (!$this->evaluate($condition, $context)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Evaluate ANY condition (OR logic).
     */
    protected function evaluateAny(array $conditions, array $context): bool
    {
        foreach ($conditions as $condition) {
            if ($this->evaluate($condition, $context)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Evaluate a single leaf condition.
     */
    protected function evaluateLeaf(array $condition, array $context): bool
    {
        $field = $condition['field'] ?? null;
        $operator = $condition['operator'] ?? '=';
        $expectedValue = $condition['value'] ?? null;

        if ($field === null) {
            return false;
        }

        // Validate operator
        if (!in_array($operator, $this->allowedOperators)) {
            return false;
        }

        // Resolve the actual field value from context
        $actualValue = $this->resolveField($field, $context);

        // Resolve the expected value (could be a literal or a field reference)
        $resolvedExpected = $this->resolveValue($expectedValue, $context);

        return $this->compare($actualValue, $operator, $resolvedExpected);
    }

    /**
     * Resolve a field reference from the context.
     *
     * @param string $field Field reference like "user.id" or "resource.owner_id"
     * @param array $context
     * @return mixed
     */
    protected function resolveField(string $field, array $context)
    {
        $parts = explode('.', $field, 2);

        if (count($parts) !== 2) {
            return null;
        }

        [$source, $attribute] = $parts;

        $sourceData = $context[$source] ?? null;

        if ($sourceData === null) {
            return null;
        }

        return $this->getNestedValue($sourceData, $attribute);
    }

    /**
     * Resolve a value that could be a literal or a field reference.
     *
     * @param mixed $value
     * @param array $context
     * @return mixed
     */
    protected function resolveValue($value, array $context)
    {
        // If it's a string that looks like a field reference, resolve it
        if (is_string($value) && $this->isFieldReference($value)) {
            return $this->resolveField($value, $context);
        }

        return $value;
    }

    /**
     * Check if a value looks like a field reference.
     */
    protected function isFieldReference($value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        // Must be in format "source.attribute"
        return (bool) preg_match('/^(user|resource|context)\.[a-zA-Z0-9_.]+$/', $value);
    }

    /**
     * Get a nested value from an object or array using dot notation.
     *
     * @param mixed $data
     * @param string $attribute Dot-notation attribute path
     * @return mixed
     */
    protected function getNestedValue($data, string $attribute)
    {
        $parts = explode('.', $attribute);
        $current = $data;

        foreach ($parts as $part) {
            if ($current === null) {
                return null;
            }

            if (is_array($current)) {
                $current = $current[$part] ?? null;
            } elseif (is_object($current)) {
                $current = $current->{$part} ?? null;
            } else {
                return null;
            }
        }

        return $current;
    }

    /**
     * Compare two values using the specified operator.
     *
     * @param mixed $actual
     * @param string $operator
     * @param mixed $expected
     * @return bool
     */
    protected function compare($actual, string $operator, $expected): bool
    {
        switch ($operator) {
            case '=':
            case '==':
                return $actual == $expected;

            case '===':
                return $actual === $expected;

            case '!=':
                return $actual != $expected;

            case '!==':
                return $actual !== $expected;

            case '>':
                return $actual > $expected;

            case '>=':
                return $actual >= $expected;

            case '<':
                return $actual < $expected;

            case '<=':
                return $actual <= $expected;

            case 'in':
                return is_array($expected) && in_array($actual, $expected);

            case 'not_in':
                return is_array($expected) && !in_array($actual, $expected);

            case 'contains':
                return is_string($actual) && is_string($expected) && str_contains($actual, $expected);

            case 'starts_with':
                return is_string($actual) && is_string($expected) && str_starts_with($actual, $expected);

            case 'ends_with':
                return is_string($actual) && is_string($expected) && str_ends_with($actual, $expected);

            case 'exists':
                return $actual !== null;

            case 'not_exists':
                return $actual === null;

            default:
                return false;
        }
    }
}