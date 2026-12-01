<?php

namespace App\Modules\Organizations\Actions;

use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Organizations\Services\OrganizationMembershipService;
use Illuminate\Validation\ValidationException;

class UpdateMemberRoleAction
{
    public function __construct(private OrganizationMembershipService $memberships) {}

    public function execute(OrganizationMember $member, OrganizationRole $newRole): OrganizationMember
    {
        if ($member->role === OrganizationRole::Owner
            && $newRole !== OrganizationRole::Owner
            && $this->memberships->ownerCount($member->organization_id) <= 1) {
            throw ValidationException::withMessages([
                'role' => ['An organization must always have at least one Owner.'],
            ]);
        }

        $member->update(['role' => $newRole]);

        return $member;
    }
}
