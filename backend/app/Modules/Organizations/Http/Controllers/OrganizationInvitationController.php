<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organizations\Actions\AcceptInvitationAction;
use App\Modules\Organizations\Actions\InviteMemberAction;
use App\Modules\Organizations\Http\Requests\InviteMemberRequest;
use App\Modules\Organizations\Http\Resources\OrganizationInvitationResource;
use App\Modules\Organizations\Http\Resources\OrganizationMemberResource;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\OrganizationRole;
use Illuminate\Http\Request;

class OrganizationInvitationController extends Controller
{
    public function index(Organization $organization)
    {
        $this->authorize('manageMembers', $organization);

        return OrganizationInvitationResource::collection(
            $organization->invitations()->whereNull('accepted_at')->get()
        );
    }

    public function store(InviteMemberRequest $request, Organization $organization, InviteMemberAction $action)
    {
        $invitation = $action->execute(
            $organization,
            $request->user(),
            $request->validated()['email'],
            OrganizationRole::from($request->validated()['role'])
        );

        return response()->json(['data' => new OrganizationInvitationResource($invitation)], 201);
    }

    public function destroy(Organization $organization, OrganizationInvitation $invitation)
    {
        $this->authorize('manageMembers', $organization);

        abort_if($invitation->organization_id !== $organization->id, 404);

        $invitation->delete();

        return response()->json(['message' => 'Invitation revoked.']);
    }

    public function accept(Request $request, string $token, AcceptInvitationAction $action)
    {
        $invitation = OrganizationInvitation::where('token', $token)->firstOrFail();

        $member = $action->execute($invitation, $request->user());

        return new OrganizationMemberResource($member->load('user'));
    }
}
