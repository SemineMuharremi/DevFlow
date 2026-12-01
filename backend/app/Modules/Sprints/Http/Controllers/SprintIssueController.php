<?php

namespace App\Modules\Sprints\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Issues\Models\Issue;
use App\Modules\Projects\Models\Project;
use App\Modules\Sprints\Actions\AddIssueToSprintAction;
use App\Modules\Sprints\Http\Requests\AddSprintIssueRequest;
use App\Modules\Sprints\Http\Resources\SprintIssueResource;
use App\Modules\Sprints\Models\Sprint;
use Illuminate\Http\Request;

class SprintIssueController extends Controller
{
    public function store(AddSprintIssueRequest $request, Project $project, Sprint $sprint, AddIssueToSprintAction $action)
    {
        abort_if($sprint->project_id !== $project->id, 404);

        $issue = Issue::where('project_id', $project->id)->findOrFail($request->validated()['issue_id']);
        $sprintIssue = $action->execute($sprint, $issue);

        return response()->json(['data' => new SprintIssueResource($sprintIssue)], 201);
    }

    public function destroy(Request $request, Project $project, Sprint $sprint, Issue $issue)
    {
        abort_if($sprint->project_id !== $project->id, 404);
        $this->authorize('manage', $sprint);

        $sprintIssue = $sprint->activeSprintIssues()->where('issue_id', $issue->id)->first();
        abort_if($sprintIssue === null, 404);

        $sprintIssue->update(['removed_at' => now()]);

        return response()->json(['message' => 'Issue removed from sprint.']);
    }
}
