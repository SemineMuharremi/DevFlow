<?php

namespace App\Modules\Issues\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Services\AnalyticsCache;
use App\Modules\Issues\Actions\CreateIssueAction;
use App\Modules\Issues\Actions\UpdateIssueAction;
use App\Modules\Issues\Http\Requests\CreateIssueRequest;
use App\Modules\Issues\Http\Requests\UpdateIssueRequest;
use App\Modules\Issues\Http\Resources\IssueResource;
use App\Modules\Issues\Models\Issue;
use App\Modules\Projects\Models\Project;
use Illuminate\Http\Request;

class IssueController extends Controller
{
    /** Allow-listed filter keys — never pass arbitrary column names through to the query (docs/05-api-specification.md §1). */
    private const FILTERABLE = ['status_id', 'priority_id', 'assignee_id', 'type', 'parent_issue_id'];

    /** Allow-listed sort keys. */
    private const SORTABLE = ['due_date', 'created_at', 'number', 'estimate_points'];

    public function index(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        $query = Issue::query()
            ->where('project_id', $project->id)
            ->with(['status', 'priority', 'labels', 'project']);

        $filters = (array) $request->input('filter', []);

        foreach (self::FILTERABLE as $key) {
            if (array_key_exists($key, $filters) && $filters[$key] !== '') {
                $query->where($key, $filters[$key]);
            }
        }

        if (! empty($filters['label_id'])) {
            $query->whereHas('labels', fn ($q) => $q->whereKey($filters['label_id']));
        }

        foreach (explode(',', (string) $request->input('sort', '')) as $sort) {
            $sort = trim($sort);
            if ($sort === '') {
                continue;
            }

            $direction = 'asc';
            if (str_starts_with($sort, '-')) {
                $direction = 'desc';
                $sort = substr($sort, 1);
            }

            if (in_array($sort, self::SORTABLE, true)) {
                $query->orderBy($sort, $direction);
            }
        }

        $issues = $query->paginate(min((int) $request->integer('per_page', 25), 100));

        return IssueResource::collection($issues);
    }

    public function store(CreateIssueRequest $request, Project $project, CreateIssueAction $action)
    {
        $issue = $action->execute($project, $request->user(), $request->validated());
        $issue->load(['status', 'priority', 'labels', 'project']);

        return response()->json(['data' => new IssueResource($issue)], 201);
    }

    public function show(Request $request, Project $project, Issue $issue)
    {
        $this->authorize('view', $project);
        abort_if($issue->project_id !== $project->id, 404);
        $this->authorize('view', $issue);

        $issue->load(['status', 'priority', 'labels', 'project']);

        return new IssueResource($issue);
    }

    public function update(UpdateIssueRequest $request, Project $project, Issue $issue, UpdateIssueAction $action)
    {
        abort_if($issue->project_id !== $project->id, 404);

        $issue = $action->execute($issue, $request->user(), $request->validated());
        $issue->load(['status', 'priority', 'labels', 'project']);

        return new IssueResource($issue);
    }

    public function destroy(Request $request, Project $project, Issue $issue, AnalyticsCache $analyticsCache)
    {
        abort_if($issue->project_id !== $project->id, 404);
        $this->authorize('delete', $issue);

        $issue->delete();

        $analyticsCache->forgetProjectOverview($project->id);
        $analyticsCache->forgetOrganizationOverview($project->organization_id);

        return response()->json(['message' => 'Issue deleted.']);
    }
}
