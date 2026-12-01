<?php

namespace App\Support\Tenancy;

/**
 * Per-request holder for the authenticated user's validated "active
 * organization". Bound as a singleton in the container and populated by
 * App\Support\Http\Middleware\ResolveTenantContext — never trust a value
 * here that didn't go through that middleware's membership check.
 */
class TenantContext
{
    private ?int $organizationId = null;

    public function set(int $organizationId): void
    {
        $this->organizationId = $organizationId;
    }

    public function organizationId(): ?int
    {
        return $this->organizationId;
    }

    public function hasContext(): bool
    {
        return $this->organizationId !== null;
    }
}
