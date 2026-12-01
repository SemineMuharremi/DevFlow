<?php

namespace App\Modules\Sprints\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sprints\Actions\CloseSprintAction;
use App\Modules\Sprints\Actions\CreateSprintAction;
use App\Modules\Sprints\Actions\StartSprintAction;
use App\Modules\Sprints\Http\Requests\CreateSprintRequest;
use App\Modules\Sprints\Http\Requests\UpdateSprintRequest;
use App\Modules\Sprints\Http\Resources\SprintResource;
use App\Modules\Sprints\Models\Sprint;
use App\Modules\Sprints\SprintStatus;
use App\Modules\Projects\Models\Project;
use Illuminate\Http\Request;

class SprintController extends Controller
{
    public function index(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        $sprints = Sprint::where('project_id', $project->id)
            ->orderByDesc('starts_on')
            ->paginate(min((int) $request->integer('per_page', 25), 100));

        return SprintResource::collection($sprints);
    }

    public function store(CreateSprintRequest $request, Project $project, CreateSprintAction $action)
    {
        $sprint = $action->execute($project, $request->validated());

        return response()->json(['data' => new SprintResource($sprint)], 201);
    }

    public function show(Request $request, Project $project, Sprint $sprint)
    {
        abort_if($sprint->project_id !== $project->id, 404);
        $this->authorize('view', $sprint);

        return new SprintResource($sprint);
    }

    public function update(UpdateSprintRequest $request, Project $project, Sprint $sprint)
    {
        abort_if($sprint->project_id !== $project->id, 404);

        $sprint->update($request->validated());

        return new SprintResource($sprint);
    }

    public function start(Request $request, Project $project, Sprint $sprint, StartSprintAction $action)
    {
        abort_if($sprint->project_id !== $project->id, 404);
        $this->authorize('manage', $sprint);

        $sprint = $action->execute($sprint);

        return new SprintResource($sprint);
    }

    public function close(Request $request, Project $project, Sprint $sprint, CloseSprintAction $action)
    {
        abort_if($sprint->project_id !== $project->id, 404);
        $this->authorize('manage', $sprint);

        $sprint = $action->execute($sprint);

        return new SprintResource($sprint);
    }

    public function burndown(Request $request, Project $project, Sprint $sprint)
    {
        abort_if($sprint->project_id !== $project->id, 404);
        $this->authorize('view', $sprint);

        if ($sprint->status === SprintStatus::Completed->value) {
            $snapshot = $sprint->snapshot?->snapshot ?? ['issues' => []];

            return response()->json(['data' => [
                'sprint_id' => $sprint->id,
                'status' => $sprint->status,
                'source' => 'snapshot',
                'issues' => $snapshot['issues'],
            ]]);
        }

        $issues = $sprint->activeSprintIssues()->with('issue.status')->get()->map(fn ($si) => [
            'issue_id' => $si->issue_id,
            'status_id' => $si->issue->status_id,
            'status_category' => $si->issue->status->category,
            'estimate_points' => $si->issue->estimate_points,
        ])->values();

        return response()->json(['data' => [
            'sprint_id' => $sprint->id,
            'status' => $sprint->status,
            'source' => 'live',
            'issues' => $issues,
        ]]);
    }
}
