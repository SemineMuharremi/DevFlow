<?php

namespace App\Modules\Organizations\Actions;

use App\Models\User;
use App\Modules\Organizations\Events\MemberJoined;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\Models\OrganizationMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcceptInvitationAction
{
    public function execute(OrganizationInvitation $invitation, User $user): OrganizationMember
    {
        if ($invitation->isAccepted()) {
            throw ValidationException::withMessages([
                'token' => ['This invitation has already been accepted.'],
            ]);
        }

        if ($invitation->isExpired()) {
            throw ValidationException::withMessages([
                'token' => ['This invitation has expired.'],
            ]);
        }

        if (strcasecmp($invitation->email, $user->email) !== 0) {
            throw ValidationException::withMessages([
                'token' => ['This invitation was issued to a different email address.'],
            ]);
        }

        return DB::transaction(function () use ($invitation, $user) {
            $member = OrganizationMember::create([
                'organization_id' => $invitation->organization_id,
                'user_id' => $user->id,
                'role' => $invitation->role,
            ]);

            $invitation->update(['accepted_at' => now()]);

            event(new MemberJoined($member));

            return $member;
        });
    }
}
