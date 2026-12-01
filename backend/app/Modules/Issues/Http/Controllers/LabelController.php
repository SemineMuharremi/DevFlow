<?php

namespace App\Modules\Issues\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Issues\Http\Requests\CreateLabelRequest;
use App\Modules\Issues\Http\Requests\UpdateLabelRequest;
use App\Modules\Issues\Http\Resources\LabelResource;
use App\Modules\Issues\Models\Label;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Http\Request;

class LabelController extends Controller
{
    public function index(Request $request, Organization $organization)
    {
        $this->authorize('viewAny', [Label::class, $organization]);

        return LabelResource::collection(
            Label::withoutTenantScope()->where('organization_id', $organization->id)->orderBy('name')->get()
        );
    }

    public function store(CreateLabelRequest $request, Organization $organization)
    {
        $label = Label::create($request->validated() + ['organization_id' => $organization->id]);

        return response()->json(['data' => new LabelResource($label)], 201);
    }

    public function update(UpdateLabelRequest $request, Organization $organization, Label $label)
    {
        abort_if($label->organization_id !== $organization->id, 404);

        $label->update($request->validated());

        return new LabelResource($label);
    }

    public function destroy(Request $request, Organization $organization, Label $label)
    {
        $this->authorize('delete', $label);

        abort_if($label->organization_id !== $organization->id, 404);

        $label->delete();

        return response()->json(['message' => 'Label deleted.']);
    }
}
