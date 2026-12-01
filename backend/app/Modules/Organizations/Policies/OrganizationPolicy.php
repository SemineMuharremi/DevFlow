<?php

namespace App\Modules\Organizations\Policies;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Organizations\Services\OrganizationMembershipService;

class OrganizationPolicy
{
    public function __construct(private OrganizationMembershipService $memberships) {}

    public function view(User $user, Organization $organization): bool
    {
        return $this->memberships->isMember($user, $organization);
    }

    public function update(User $user, Organization $organization): bool
    {
        return $this->memberships->hasAtLeast($user, $organization, OrganizationRole::Admin);
    }

    public function viewMembers(User $user, Organization $organization): bool
    {
        return $this->memberships->isMember($user, $organization);
    }

    public function manageMembers(User $user, Organization $organization): bool
    {
        return $this->memberships->hasAtLeast($user, $organization, OrganizationRole::Admin);
    }

    public function manageSettings(User $user, Organization $organization): bool
    {
        return $this->memberships->hasAtLeast($user, $organization, OrganizationRole::Admin);
    }
}
