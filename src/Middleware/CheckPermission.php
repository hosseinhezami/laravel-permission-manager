<?php

namespace HosseinHezami\PermissionManager\Middleware;

use Closure;
use Illuminate\Http\Request;
use HosseinHezami\PermissionManager\Exceptions\UnauthorizedException;
use HosseinHezami\PermissionManager\Support\MiddlewareParser;

/**
 * Advanced permission middleware with DSL support.
 *
 * Usage examples:
 *   ->middleware('pm:permission:users.edit')
 *   ->middleware('pm:permission:any:users.edit,users.view')
 *   ->middleware('pm:permission:all:users.edit,users.view')
 *   ->middleware('pm:permission:not:users.delete')
 *   ->middleware('pm:role:admin')
 *   ->middleware('pm:role:any:admin,manager')
 *   ->middleware('pm:role:all:admin,editor')
 */
class CheckPermission
{
    protected MiddlewareParser $parser;

    public function __construct(MiddlewareParser $parser)
    {
        $this->parser = $parser;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ...$parameters)
    {
        $user = $request->user();

        if (!$user) {
            throw UnauthorizedException::notLoggedIn();
        }

        // Parse all middleware parameters
        $directives = $this->parser->parseMany($parameters);

        // Evaluate each directive (AND logic between directives)
        foreach ($directives as $directive) {
            if (!$this->evaluateDirective($user, $directive)) {
                throw UnauthorizedException::forPermissions($directive['values']);
            }
        }

        return $next($request);
    }

    /**
     * Evaluate a single directive against the user.
     *
     * @param mixed $user
     * @param array $directive
     * @return bool
     */
    protected function evaluateDirective($user, array $directive): bool
    {
        $type = $directive['type'];
        $mode = $directive['mode'];
        $values = $directive['values'];

        if ($type === 'role') {
            return $this->evaluateRole($user, $mode, $values);
        }

        return $this->evaluatePermission($user, $mode, $values);
    }

    /**
     * Evaluate role-based directive.
     *
     * @param mixed $user
     * @param string $mode
     * @param array $values
     * @return bool
     */
    protected function evaluateRole($user, string $mode, array $values): bool
    {
        switch ($mode) {
            case 'any':
                return $user->hasAnyRole($values);

            case 'all':
                return $user->hasAllRoles($values);

            case 'not':
                return !$user->hasAnyRole($values);

            case 'single':
            default:
                return $user->hasRole($values[0] ?? '');
        }
    }

    /**
     * Evaluate permission-based directive.
     *
     * @param mixed $user
     * @param string $mode
     * @param array $values
     * @return bool
     */
    protected function evaluatePermission($user, string $mode, array $values): bool
    {
        switch ($mode) {
            case 'any':
                return $user->hasAnyPermission($values);

            case 'all':
                return $user->hasAllPermissions($values);

            case 'not':
                return !$user->hasAnyPermission($values);

            case 'single':
            default:
                return $user->hasPermissionTo($values[0] ?? '');
        }
    }
}