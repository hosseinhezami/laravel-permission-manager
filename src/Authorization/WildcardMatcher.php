<?php

namespace HosseinHezami\PermissionManager\Authorization;

use Illuminate\Support\Str;

class WildcardMatcher
{
    /**
     * Check if a permission string matches a pattern.
     */
    public function matches(string $pattern, string $permission): bool
    {
        // Support negation (e.g., !users.delete)
        if (Str::startsWith($pattern, '!')) {
            return !Str::is(substr($pattern, 1), $permission);
        }

        return Str::is($pattern, $permission);
    }

    /**
     * Check if a permission matches any pattern in an array.
     */
    public function matchesAny(array $patterns, string $permission): bool
    {
        foreach ($patterns as $pattern) {
            if ($this->matches($pattern, $permission)) {
                return true;
            }
        }
        return false;
    }
}