<?php

namespace App\Modules\Organizations\Actions;

use App\Models\User;
use App\Modules\Organizations\Events\MemberInvited;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\OrganizationRole;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InviteMemberAction
{
    public function execute(Organization $organization, User $inviter, string $email, OrganizationRole $role): OrganizationInvitation
    {
        if ($organization->users()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['This user is already a member of the organization.'],
            ]);
        }

        $invitation = OrganizationInvitation::create([
            'organization_id' => $organization->id,
            'email' => $email,
            'role' => $role,
            'token' => Str::random(64),
            'invited_by' => $inviter->id,
            'expires_at' => Carbon::now()->addDays(7),
        ]);

        event(new MemberInvited($invitation));

        return $invitation;
    }
}
