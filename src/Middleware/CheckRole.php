<?php

namespace HosseinHezami\PermissionManager\Middleware;

use Closure;
use Illuminate\Http\Request;
use HosseinHezami\PermissionManager\Exceptions\UnauthorizedException;

/**
 * Dedicated role-checking middleware.
 *
 * Usage examples:
 *   ->middleware('role:admin')
 *   ->middleware('role:admin|manager')       // OR logic
 *   ->middleware('role:admin,editor')         // AND logic
 */
class CheckRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $roles, string $mode = 'any')
    {
        $user = $request->user();

        if (!$user) {
            throw UnauthorizedException::notLoggedIn();
        }

        // Split roles by pipe (OR) or comma (AND)
        if (str_contains($roles, '|')) {
            $roleList = array_filter(array_map('trim', explode('|', $roles)));
            if (!$user->hasAnyRole($roleList)) {
                throw UnauthorizedException::forRoles($roleList);
            }
        } elseif (str_contains($roles, ',')) {
            $roleList = array_filter(array_map('trim', explode(',', $roles)));
            if (!$user->hasAllRoles($roleList)) {
                throw UnauthorizedException::forRoles($roleList);
            }
        } else {
            if (!$user->hasRole($roles)) {
                throw UnauthorizedException::forRoles([$roles]);
            }
        }

        return $next($request);
    }
}