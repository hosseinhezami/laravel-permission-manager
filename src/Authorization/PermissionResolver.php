<?php

namespace HosseinHezami\PermissionManager\Authorization;

use Illuminate\Support\Collection;

class PermissionResolver
{
    protected WildcardMatcher $matcher;

    public function __construct(WildcardMatcher $matcher)
    {
        $this->matcher = $matcher;
    }

    /**
     * Check a permission against a collection of permission models.
     */
    public function checkPermissionAgainstCollection(string $ability, Collection $permissions, string $effectField = 'effect'): ?AuthorizationResult
    {
        // First pass: check for explicit DENY
        foreach ($permissions as $permission) {
            if ($this->matcher->matches($permission->route, $ability)) {
                $effect = $permission->pivot->$effectField ?? ($permission->$effectField ?? 'allow');
                if ($effect === 'deny') {
                    return new AuthorizationResult(
                        false,
                        'explicit_deny',
                        'permission:' . $permission->id,
                        ['matched_pattern' => $permission->route]
                    );
                }
            }
        }

        // Second pass: check for ALLOW
        foreach ($permissions as $permission) {
            if ($this->matcher->matches($permission->route, $ability)) {
                $effect = $permission->pivot->$effectField ?? ($permission->$effectField ?? 'allow');
                if ($effect === 'allow') {
                    return new AuthorizationResult(
                        true,
                        'explicit_allow',
                        'permission:' . $permission->id,
                        ['matched_pattern' => $permission->route]
                    );
                }
            }
        }

        return null; // No match found
    }
}