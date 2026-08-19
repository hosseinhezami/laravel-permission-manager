<?php

namespace HosseinHezami\PermissionManager\Authorization;

class AuthorizationResult
{
    public bool $allowed;
    public string $reason;
    public ?string $source;
    public array $metadata;

    public function __construct(bool $allowed, string $reason = '', ?string $source = null, array $metadata = [])
    {
        $this->allowed = $allowed;
        $this->reason = $reason;
        $this->source = $source;
        $this->metadata = $metadata;
    }

    public function isAllowed(): bool
    {
        return $this->allowed;
    }

    public function isDenied(): bool
    {
        return !$this->allowed;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function toArray(): array
    {
        return [
            'allowed' => $this->allowed,
            'reason' => $this->reason,
            'source' => $this->source,
            'metadata' => $this->metadata,
        ];
    }
}