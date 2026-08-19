<?php

namespace HosseinHezami\PermissionManager\Support;

/**
 * Parses middleware parameter strings into structured directive arrays.
 *
 * Supported formats:
 *   pm:permission:users.edit
 *   pm:role:admin
 *   pm:permission:any:users.edit,users.view
 *   pm:permission:all:users.edit,users.view
 *   pm:permission:not:users.delete
 *   pm:role:any:admin,manager
 *   pm:role:all:admin,editor
 */
class MiddlewareParser
{
    /**
     * Parse a middleware parameter string.
     *
     * @param string $parameter
     * @return array ['type' => 'permission|role', 'mode' => 'single|any|all|not', 'values' => [...]]
     */
    public function parse(string $parameter): array
    {
        $parts = explode(':', $parameter);

        if (count($parts) < 2) {
            return $this->buildResult('permission', 'single', [$parameter]);
        }

        $type = $parts[0];

        // Validate type
        if (!in_array($type, ['permission', 'role'])) {
            return $this->buildResult('permission', 'single', [$parameter]);
        }

        // Check for mode (any, all, not)
        if (count($parts) >= 3 && in_array($parts[1], ['any', 'all', 'not'])) {
            $mode = $parts[1];
            $values = $this->splitValues($parts[2]);

            return $this->buildResult($type, $mode, $values);
        }

        // Simple mode: pm:permission:users.edit or pm:role:admin
        $values = $this->splitValues($parts[1]);

        return $this->buildResult($type, 'single', $values);
    }

    /**
     * Parse multiple middleware parameters.
     *
     * @param array $parameters
     * @return array
     */
    public function parseMany(array $parameters): array
    {
        return array_map([$this, 'parse'], $parameters);
    }

    /**
     * Split a value string into an array.
     * Supports both | (pipe) and , (comma) as separators.
     *
     * @param string $value
     * @return array
     */
    protected function splitValues(string $value): array
    {
        // Use | as primary separator (safe for Laravel middleware)
        // Fall back to , if | is not present
        $separator = str_contains($value, '|') ? '|' : ',';

        return array_filter(
            array_map('trim', explode($separator, $value)),
            fn($v) => $v !== ''
        );
    }

    /**
     * Build a structured result array.
     *
     * @param string $type
     * @param string $mode
     * @param array $values
     * @return array
     */
    protected function buildResult(string $type, string $mode, array $values): array
    {
        return [
            'type' => $type,
            'mode' => $mode,
            'values' => $values,
        ];
    }
}