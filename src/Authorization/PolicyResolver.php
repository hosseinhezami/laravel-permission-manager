<?php

namespace HosseinHezami\PermissionManager\Authorization;

use Closure;
use Illuminate\Support\Facades\Gate;

/**
 * Manages dynamic ability definitions and policy integration.
 */
class PolicyResolver
{
    /**
     * Registered custom ability closures.
     *
     * @var array<string, Closure>
     */
    protected array $abilities = [];

    /**
     * Define a custom ability with a closure.
     *
     * @param string $ability
     * @param Closure $callback
     * @return $this
     */
    public function define(string $ability, Closure $callback): self
    {
        $this->abilities[$ability] = $callback;

        // Register with Laravel Gate
        Gate::define($ability, $callback);

        return $this;
    }

    /**
     * Check if a custom ability is defined.
     *
     * @param string $ability
     * @return bool
     */
    public function hasAbility(string $ability): bool
    {
        return isset($this->abilities[$ability]);
    }

    /**
     * Get the closure for a custom ability.
     *
     * @param string $ability
     * @return Closure|null
     */
    public function getAbility(string $ability): ?Closure
    {
        return $this->abilities[$ability] ?? null;
    }

    /**
     * Evaluate a custom ability.
     *
     * @param mixed $user
     * @param string $ability
     * @param mixed $arguments
     * @return bool|null
     */
    public function evaluate($user, string $ability, $arguments = [])
    {
        if (!$this->hasAbility($ability)) {
            return null;
        }

        $callback = $this->abilities[$ability];

        return call_user_func_array($callback, array_merge([$user], (array) $arguments));
    }

    /**
     * Get all registered abilities.
     *
     * @return array
     */
    public function getAbilities(): array
    {
        return array_keys($this->abilities);
    }

    /**
     * Clear all registered abilities.
     *
     * @return $this
     */
    public function clear(): self
    {
        $this->abilities = [];

        return $this;
    }
}