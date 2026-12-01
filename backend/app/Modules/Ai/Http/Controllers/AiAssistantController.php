<?php

namespace App\Modules\Ai\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ai\Http\Resources\AiRequestResource;
use App\Modules\Ai\Models\AiRequest;
use App\Modules\Ai\Services\AiAssistantService;
use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssuePriority;
use App\Modules\Projects\Models\Project;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    public function generateDescription(Request $request, Issue $issue, AiAssistantService $ai)
    {
        $this->authorize('view', $issue);

        return response()->json(['data' => $ai->generateDescription($issue, $request->user())]);
    }

    public function suggestPriority(Request $request, Issue $issue, AiAssistantService $ai)
    {
        $this->authorize('view', $issue);

        $priorityNames = IssuePriority::withoutTenantScope()
            ->where('organization_id', $issue->organization_id)
            ->pluck('name')
            ->all();

        return response()->json(['data' => $ai->suggestPriority($issue, $priorityNames, $request->user())]);
    }

    public function breakdownSubtasks(Request $request, Issue $issue, AiAssistantService $ai)
    {
        $this->authorize('view', $issue);

        return response()->json(['data' => $ai->breakdownSubtasks($issue, $request->user())]);
    }

    public function projectSummary(Request $request, Project $project, AiAssistantService $ai)
    {
        $this->authorize('view', $project);

        $issuesByStatus = Issue::where('project_id', $project->id)
            ->join('issue_statuses', 'issues.status_id', '=', 'issue_statuses.id')
            ->selectRaw('issue_statuses.name, count(*) as count')
            ->groupBy('issue_statuses.name')
            ->pluck('count', 'name')
            ->all();

        return response()->json(['data' => $ai->summarizeProject($project, $issuesByStatus, $request->user())]);
    }

    public function projectRisks(Request $request, Project $project, AiAssistantService $ai)
    {
        $this->authorize('view', $project);

        $atRisk = Issue::where('project_id', $project->id)
            ->whereNotNull('due_date')
            ->where('due_date', '<', now()->toDateString())
            ->whereHas('status', fn ($q) => $q->whereNotIn('category', ['done', 'cancelled']))
            ->get(['id', 'title', 'due_date'])
            ->map(fn (Issue $issue) => ['issue_id' => $issue->id, 'title' => $issue->title, 'due_date' => $issue->due_date?->toDateString()])
            ->all();

        return response()->json(['data' => $ai->riskFlags($project, $atRisk, $request->user())]);
    }

    public function index(Request $request, TenantContext $tenant)
    {
        $this->authorize('viewAny', [AiRequest::class, $tenant->organizationId()]);

        $requests = AiRequest::orderByDesc('created_at')
            ->paginate(min((int) $request->integer('per_page', 25), 100));

        return AiRequestResource::collection($requests);
    }

    public function show(Request $request, AiRequest $aiRequest)
    {
        $this->authorize('view', $aiRequest);

        return new AiRequestResource($aiRequest);
    }
}
