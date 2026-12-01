<?php

namespace App\Modules\Issues\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Issues\Http\Requests\CreateIssuePriorityRequest;
use App\Modules\Issues\Http\Requests\UpdateIssuePriorityRequest;
use App\Modules\Issues\Http\Resources\IssuePriorityResource;
use App\Modules\Issues\Models\IssuePriority;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Http\Request;

class IssuePriorityController extends Controller
{
    public function index(Request $request, Organization $organization)
    {
        $this->authorize('viewAny', [IssuePriority::class, $organization]);

        return IssuePriorityResource::collection(
            IssuePriority::withoutTenantScope()->where('organization_id', $organization->id)->orderBy('level')->get()
        );
    }

    public function store(CreateIssuePriorityRequest $request, Organization $organization)
    {
        $priority = IssuePriority::create($request->validated() + ['organization_id' => $organization->id]);

        return response()->json(['data' => new IssuePriorityResource($priority)], 201);
    }

    public function update(UpdateIssuePriorityRequest $request, Organization $organization, IssuePriority $priority)
    {
        abort_if($priority->organization_id !== $organization->id, 404);

        $priority->update($request->validated());

        return new IssuePriorityResource($priority);
    }

    public function destroy(Request $request, Organization $organization, IssuePriority $priority)
    {
        $this->authorize('delete', $priority);

        abort_if($priority->organization_id !== $organization->id, 404);

        $priority->delete();

        return response()->json(['message' => 'Priority deleted.']);
    }
}
