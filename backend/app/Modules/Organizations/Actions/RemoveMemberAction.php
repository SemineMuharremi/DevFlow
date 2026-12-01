<?php

namespace App\Modules\Organizations\Actions;

use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Organizations\Services\OrganizationMembershipService;
use Illuminate\Validation\ValidationException;

class RemoveMemberAction
{
    public function __construct(private OrganizationMembershipService $memberships) {}

    public function execute(OrganizationMember $member): void
    {
        if ($member->role === OrganizationRole::Owner
            && $this->memberships->ownerCount($member->organization_id) <= 1) {
            throw ValidationException::withMessages([
                'member' => ['The last Owner of an organization cannot be removed.'],
            ]);
        }

        $member->delete();
    }
}
