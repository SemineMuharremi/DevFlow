<?php

namespace App\Modules\Organizations\Services;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;

/**
 * The single place other modules ask "is this user in this org, and with
 * what role" — per docs/03-architecture.md §2, cross-module reads go
 * through a module's public Service, never a direct model query.
 */
class OrganizationMembershipService
{
    public function isMember(User $user, Organization|int $organization): bool
    {
        return $this->membership($user, $organization) !== null;
    }

    public function roleOf(User $user, Organization|int $organization): ?OrganizationRole
    {
        return $this->membership($user, $organization)?->role;
    }

    public function hasAtLeast(User $user, Organization|int $organization, OrganizationRole $role): bool
    {
        $actual = $this->roleOf($user, $organization);

        return $actual !== null && $actual->atLeast($role);
    }

    public function membership(User $user, Organization|int $organization): ?OrganizationMember
    {
        $organizationId = $organization instanceof Organization ? $organization->id : $organization;

        return OrganizationMember::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $user->id)
            ->first();
    }

    public function ownerCount(Organization|int $organization): int
    {
        $organizationId = $organization instanceof Organization ? $organization->id : $organization;

        return OrganizationMember::where('organization_id', $organizationId)
            ->where('role', OrganizationRole::Owner)
            ->count();
    }
}
