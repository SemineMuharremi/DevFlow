<?php

namespace App\Modules\Issues\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Issues\Http\Requests\CreateIssueStatusRequest;
use App\Modules\Issues\Http\Requests\UpdateIssueStatusRequest;
use App\Modules\Issues\Http\Resources\IssueStatusResource;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Http\Request;

class IssueStatusController extends Controller
{
    public function index(Request $request, Organization $organization)
    {
        $this->authorize('viewAny', [IssueStatus::class, $organization]);

        return IssueStatusResource::collection(
            IssueStatus::withoutTenantScope()->where('organization_id', $organization->id)->orderBy('position')->get()
        );
    }

    public function store(CreateIssueStatusRequest $request, Organization $organization)
    {
        $status = IssueStatus::create($request->validated() + ['organization_id' => $organization->id]);

        return response()->json(['data' => new IssueStatusResource($status)], 201);
    }

    public function update(UpdateIssueStatusRequest $request, Organization $organization, IssueStatus $status)
    {
        abort_if($status->organization_id !== $organization->id, 404);

        $status->update($request->validated());

        return new IssueStatusResource($status);
    }

    public function destroy(Request $request, Organization $organization, IssueStatus $status)
    {
        $this->authorize('delete', $status);

        abort_if($status->organization_id !== $organization->id, 404);

        $status->delete();

        return response()->json(['message' => 'Status deleted.']);
    }
}
