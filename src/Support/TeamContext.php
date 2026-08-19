<?php

namespace HosseinHezami\PermissionManager\Support;

use HosseinHezami\PermissionManager\Models\Team;

/**
 * Manages the current team context for the request lifecycle.
 */
class TeamContext
{
    /**
     * The current team instance.
     */
    protected ?Team $team = null;

    /**
     * The current team ID.
     */
    protected ?int $teamId = null;

    /**
     * Set the current team by instance.
     */
    public function setTeam(Team $team): self
    {
        $this->team = $team;
        $this->teamId = $team->id;

        return $this;
    }

    /**
     * Set the current team by ID.
     */
    public function setTeamId(int $teamId): self
    {
        $this->teamId = $teamId;
        $this->team = null;

        return $this;
    }

    /**
     * Get the current team instance.
     */
    public function getTeam(): ?Team
    {
        if ($this->team === null && $this->teamId !== null) {
            $this->team = Team::find($this->teamId);
        }

        return $this->team;
    }

    /**
     * Get the current team ID.
     */
    public function getTeamId(): ?int
    {
        return $this->teamId;
    }

    /**
     * Check if a team context is set.
     */
    public function hasTeam(): bool
    {
        return $this->teamId !== null;
    }

    /**
     * Clear the current team context.
     */
    public function clear(): self
    {
        $this->team = null;
        $this->teamId = null;

        return $this;
    }
}