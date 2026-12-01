<?php

namespace App\Support\Tenancy;

use App\Support\Exceptions\TenantContextException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Applied to every tenant-scoped model. Enforces that queries only ever
 * see rows for the current active organization, and that new rows are
 * always created with it. This is layer 1 of the defense-in-depth tenant
 * isolation strategy in docs/03-architecture.md §3 — Policies (layer 2)
 * must still independently re-check organization_id on every action.
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope(new OrganizationScope);

        static::creating(function (Model $model) {
            if (! $model->organization_id) {
                $tenant = app(TenantContext::class);

                if (! $tenant->hasContext()) {
                    throw TenantContextException::missing();
                }

                $model->organization_id = $tenant->organizationId();
            }
        });
    }

    /**
     * Explicitly bypass the tenant scope. Reserved for system/admin
     * tooling — never call this from a request-handling path that
     * serves a tenant user.
     */
    public static function withoutTenantScope(): Builder
    {
        return static::withoutGlobalScope(OrganizationScope::class);
    }
}
