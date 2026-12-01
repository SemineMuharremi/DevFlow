<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organizations\Actions\RemoveMemberAction;
use App\Modules\Organizations\Actions\UpdateMemberRoleAction;
use App\Modules\Organizations\Http\Requests\UpdateMemberRoleRequest;
use App\Modules\Organizations\Http\Resources\OrganizationMemberResource;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use Illuminate\Http\Request;

class OrganizationMemberController extends Controller
{
    public function index(Request $request, Organization $organization)
    {
        $this->authorize('viewMembers', $organization);

        return OrganizationMemberResource::collection(
            $organization->members()->with('user')->paginate(
                min((int) $request->integer('per_page', 25), 100)
            )
        );
    }

    public function update(UpdateMemberRoleRequest $request, Organization $organization, OrganizationMember $member, UpdateMemberRoleAction $action)
    {
        abort_if($member->organization_id !== $organization->id, 404);

        $member = $action->execute($member, $request->validated()['role']);

        return new OrganizationMemberResource($member);
    }

    public function destroy(Request $request, Organization $organization, OrganizationMember $member, RemoveMemberAction $action)
    {
        $this->authorize('manageMembers', $organization);

        abort_if($member->organization_id !== $organization->id, 404);

        $action->execute($member);

        return response()->json(['message' => 'Member removed.']);
    }
}
