<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organizations\Actions\CreateOrganizationAction;
use App\Modules\Organizations\Http\Requests\CreateOrganizationRequest;
use App\Modules\Organizations\Http\Requests\UpdateOrganizationRequest;
use App\Modules\Organizations\Http\Resources\OrganizationResource;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    public function index(Request $request)
    {
        $organizations = $request->user()->organizations()->get();

        return OrganizationResource::collection($organizations);
    }

    public function store(CreateOrganizationRequest $request, CreateOrganizationAction $action)
    {
        $organization = $action->execute($request->user(), $request->validated());

        return response()->json(['data' => new OrganizationResource($organization)], 201);
    }

    public function show(Request $request, Organization $organization)
    {
        $this->authorize('view', $organization);

        return new OrganizationResource($organization);
    }

    public function update(UpdateOrganizationRequest $request, Organization $organization)
    {
        $organization->update($request->validated());

        return new OrganizationResource($organization);
    }
}
