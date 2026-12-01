<?php

namespace App\Modules\Projects\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Actions\CreateProjectAction;
use App\Modules\Projects\Http\Requests\CreateProjectRequest;
use App\Modules\Projects\Http\Requests\UpdateProjectRequest;
use App\Modules\Projects\Http\Resources\ProjectResource;
use App\Modules\Projects\Models\Project;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request, TenantContext $tenant)
    {
        $this->authorize('viewAny', Project::class);

        $projects = Project::query()
            ->when(
                ! $request->user()->roleIn($tenant->organizationId())?->atLeast(\App\Modules\Organizations\OrganizationRole::Admin),
                fn ($query) => $query->where(function ($q) use ($request) {
                    $q->where('is_restricted', false)
                        ->orWhereHas('members', fn ($m) => $m->whereKey($request->user()->id));
                })
            )
            ->paginate(min((int) $request->integer('per_page', 25), 100));

        return ProjectResource::collection($projects);
    }

    public function store(CreateProjectRequest $request, TenantContext $tenant, CreateProjectAction $action)
    {
        $project = $action->execute($tenant->organizationId(), $request->user(), $request->validated());

        return response()->json(['data' => new ProjectResource($project)], 201);
    }

    public function show(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        return new ProjectResource($project);
    }

    public function update(UpdateProjectRequest $request, Project $project)
    {
        $project->update($request->validated());

        return new ProjectResource($project);
    }

    public function destroy(Request $request, Project $project)
    {
        $this->authorize('delete', $project);

        $project->delete();

        return response()->json(['message' => 'Project archived.']);
    }
}
