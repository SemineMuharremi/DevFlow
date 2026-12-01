<?php

namespace App\Modules\Ai\Policies;

use App\Models\User;
use App\Modules\Ai\Models\AiRequest;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Organizations\Services\OrganizationMembershipService;

class AiRequestPolicy
{
    public function __construct(private OrganizationMembershipService $memberships) {}

    public function viewAny(User $user, int $organizationId): bool
    {
        return $this->memberships->hasAtLeast($user, $organizationId, OrganizationRole::Admin);
    }

    public function view(User $user, AiRequest $request): bool
    {
        return $this->memberships->hasAtLeast($user, $request->organization_id, OrganizationRole::Admin);
    }
}
