<?php

namespace HosseinHezami\PermissionManager\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class UnauthorizedException extends HttpException
{
    /**
     * Create exception for not logged in user.
     */
    public static function notLoggedIn(): self
    {
        return new static(403, 'User is not logged in.');
    }

    /**
     * Create exception for missing permissions.
     */
    public static function forPermissions(array $permissions): self
    {
        $permissionString = implode(', ', $permissions);

        return new static(403, "User does not have the required permissions: {$permissionString}");
    }

    /**
     * Create exception for missing roles.
     */
    public static function forRoles(array $roles): self
    {
        $roleString = implode(', ', $roles);

        return new static(403, "User does not have the required roles: {$roleString}");
    }
}