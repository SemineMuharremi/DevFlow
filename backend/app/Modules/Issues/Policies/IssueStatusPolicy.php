<?php

namespace App\Modules\Issues\Policies;

use App\Models\User;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Organizations\Services\OrganizationMembershipService;

class IssueStatusPolicy
{
    public function __construct(private OrganizationMembershipService $memberships) {}

    public function viewAny(User $user, Organization $organization): bool
    {
        return $this->memberships->isMember($user, $organization);
    }

    public function manage(User $user, Organization $organization): bool
    {
        return $this->memberships->hasAtLeast($user, $organization, OrganizationRole::Admin);
    }

    public function delete(User $user, IssueStatus $status): bool
    {
        return $this->memberships->hasAtLeast($user, $status->organization_id, OrganizationRole::Admin);
    }
}
