<?php

namespace App\Support\Http\Middleware;

use App\Modules\Organizations\Models\OrganizationMember;
use App\Support\Exceptions\TenantContextException;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;

/**
 * Resolves and validates the active-organization context for tenant-scoped
 * routes. The organization id is read from the X-Organization-Id header
 * (or the {organization} route parameter for web-style routes) and is
 * ALWAYS re-checked against the authenticated user's actual membership
 * before being trusted — see docs/03-architecture.md §3.
 */
class ResolveTenantContext
{
    public function __construct(private TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next)
    {
        $organizationId = $request->route('organization')?->id
            ?? $request->header('X-Organization-Id');

        if (! $organizationId) {
            throw TenantContextException::missing();
        }

        $user = $request->user();

        $isMember = OrganizationMember::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $user->id)
            ->exists();

        if (! $isMember) {
            throw TenantContextException::notAMember();
        }

        $this->tenantContext->set((int) $organizationId);

        return $next($request);
    }
}
