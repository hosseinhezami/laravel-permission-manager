<?php

namespace HosseinHezami\PermissionManager\Authorization;

use Illuminate\Support\Collection;

/**
 * Immutable snapshot of a user's authorization state.
 * Used for performance optimization and debugging.
 */
class PermissionSnapshot
{
    protected int $userId;
    protected Collection $roles;
    protected Collection $allow;
    protected Collection $deny;
    protected Collection $inheritedRoles;
    protected Collection $permissions;
    protected array $context;
    protected array $metadata;

    public function __construct(array $data)
    {
        $this->userId = $data['user_id'];
        $this->roles = collect($data['roles'] ?? []);
        $this->allow = collect($data['allow'] ?? []);
        $this->deny = collect($data['deny'] ?? []);
        $this->inheritedRoles = collect($data['inherited_roles'] ?? []);
        $this->permissions = collect($data['permissions'] ?? []);
        $this->context = $data['context'] ?? [];
        $this->metadata = $data['metadata'] ?? [];
    }

    /**
     * Get the user ID.
     */
    public function getUserId(): int
    {
        return $this->userId;
    }

    /**
     * Get the user's direct roles.
     */
    public function getRoles(): Collection
    {
        return $this->roles;
    }

    /**
     * Get the allowed permissions.
     */
    public function getAllow(): Collection
    {
        return $this->allow;
    }

    /**
     * Get the denied permissions.
     */
    public function getDeny(): Collection
    {
        return $this->deny;
    }

    /**
     * Get the inherited roles.
     */
    public function getInheritedRoles(): Collection
    {
        return $this->inheritedRoles;
    }

    /**
     * Get all permissions (merged).
     */
    public function getPermissions(): Collection
    {
        return $this->permissions;
    }

    /**
     * Get the context.
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * Get metadata.
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    /**
     * Convert snapshot to array.
     */
    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'roles' => $this->roles->toArray(),
            'allow' => $this->allow->toArray(),
            'deny' => $this->deny->toArray(),
            'inherited_roles' => $this->inheritedRoles->toArray(),
            'permissions' => $this->permissions->toArray(),
            'context' => $this->context,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Convert snapshot to JSON.
     */
    public function toJson(int $options = 0): string
    {
        return json_encode($this->toArray(), $options);
    }
}