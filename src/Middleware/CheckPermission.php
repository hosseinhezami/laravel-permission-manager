<?php

namespace HosseinHezami\PermissionManager\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    public function handle(Request $request, Closure $next, $data = null)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        if (str_contains($data, 'role:')) {
            $inputData = str_replace('role:', '', $data);
            if (str_contains($inputData, '|')) {
                $inputData = explode('|', $inputData);
                $inputData = array_map('trim', $inputData);
            }
            $inputData = is_array($inputData) ? $inputData : [$inputData];
            foreach ($inputData as $role) {
                if ($user->hasRole($role)) {
                    return $next($request);
                }
            }
        }

        if (str_contains($data, 'permission:')) {
            $inputData = str_replace('permission:', '', $data);
            if (str_contains($inputData, '|')) {
                $inputData = explode('|', $inputData);
                $inputData = array_map('trim', $inputData);
            }
            $inputData = is_array($inputData) ? $inputData : [$inputData];
            foreach ($inputData as $permission) {
                if ($user->hasPermissionTo($permission)) {
                    return $next($request);
                }
            }
        }

        $routeName = optional($request->route())->getName();
        if ($routeName) {
            if ($user->hasPermissionTo($routeName)) {
                return $next($request);
            }
        }
        
        if (config('permission-manager.log_denials')) {
            logger()->warning('Permission denied', ['User ID' => $user->id, 'Path' => $request->path(), 'Route' => $routeName]);
        }

        if ($request->expectsJson()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        abort(403);
    }
}