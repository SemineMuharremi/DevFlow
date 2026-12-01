<?php

namespace App\Modules\Issues\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Issues\Actions\AddIssueDependencyAction;
use App\Modules\Issues\DependencyType;
use App\Modules\Issues\Http\Requests\AddIssueDependencyRequest;
use App\Modules\Issues\Http\Resources\IssueDependencyResource;
use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssueDependency;
use App\Modules\Projects\Models\Project;
use Illuminate\Http\Request;

class IssueDependencyController extends Controller
{
    public function index(Request $request, Project $project, Issue $issue)
    {
        abort_if($issue->project_id !== $project->id, 404);
        $this->authorize('view', $issue);

        $outgoing = $issue->dependencies()->with('dependsOnIssue.project')->get();
        $incoming = $issue->dependents()->with('issue.project')->get();

        $summarize = fn ($relatedIssue) => [
            'id' => $relatedIssue->id,
            'code' => $relatedIssue->code(),
            'title' => $relatedIssue->title,
        ];

        return response()->json(['data' => [
            'outgoing' => $outgoing->map(fn ($d) => ['id' => $d->id, 'type' => $d->type, 'issue' => $summarize($d->dependsOnIssue)])->values(),
            'incoming' => $incoming->map(fn ($d) => ['id' => $d->id, 'type' => $d->type, 'issue' => $summarize($d->issue)])->values(),
        ]]);
    }

    public function store(AddIssueDependencyRequest $request, Project $project, Issue $issue, AddIssueDependencyAction $action)
    {
        abort_if($issue->project_id !== $project->id, 404);

        $dependsOn = Issue::where('project_id', $project->id)->findOrFail($request->validated()['depends_on_issue_id']);

        $dependency = $action->execute($issue, $dependsOn, DependencyType::from($request->validated()['type']));

        return response()->json(['data' => new IssueDependencyResource($dependency)], 201);
    }

    public function destroy(Request $request, Project $project, Issue $issue, IssueDependency $dependency)
    {
        abort_if($issue->project_id !== $project->id, 404);
        abort_if($dependency->issue_id !== $issue->id, 404);
        $this->authorize('manageDependencies', $issue);

        $dependency->delete();

        return response()->json(['message' => 'Dependency removed.']);
    }
}
