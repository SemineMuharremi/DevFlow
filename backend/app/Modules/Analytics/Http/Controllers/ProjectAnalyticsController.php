<?php

namespace App\Modules\Analytics\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Services\AnalyticsCache;
use App\Modules\Issues\Models\Issue;
use App\Modules\Projects\Models\Project;
use App\Modules\Sprints\Models\Sprint;
use App\Modules\Sprints\SprintStatus;
use Illuminate\Http\Request;

class ProjectAnalyticsController extends Controller
{
    public function overview(Request $request, Project $project, AnalyticsCache $cache)
    {
        $this->authorize('view', $project);

        $data = $cache->rememberProjectOverview($project->id, function () use ($project) {
            $statusBreakdown = Issue::where('project_id', $project->id)
                ->join('issue_statuses', 'issues.status_id', '=', 'issue_statuses.id')
                ->selectRaw('issue_statuses.id as status_id, issue_statuses.name, issue_statuses.category, count(*) as count')
                ->groupBy('issue_statuses.id', 'issue_statuses.name', 'issue_statuses.category')
                ->get()
                ->toArray();

            $workload = Issue::where('project_id', $project->id)
                ->whereNotNull('assignee_id')
                ->selectRaw('assignee_id, count(*) as issue_count, sum(estimate_points) as total_points')
                ->groupBy('assignee_id')
                ->get()
                ->toArray();

            $overdue = Issue::where('project_id', $project->id)
                ->whereNotNull('due_date')
                ->where('due_date', '<', now()->toDateString())
                ->whereHas('status', fn ($q) => $q->whereNotIn('category', ['done', 'cancelled']))
                ->count();

            return [
                'project_id' => $project->id,
                'status_breakdown' => $statusBreakdown,
                'workload' => $workload,
                'overdue_count' => $overdue,
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function velocity(Request $request, Project $project, AnalyticsCache $cache)
    {
        $this->authorize('view', $project);

        $velocity = $cache->rememberProjectVelocity($project->id, function () use ($project) {
            $sprints = Sprint::where('project_id', $project->id)
                ->where('status', SprintStatus::Completed->value)
                ->with('snapshot')
                ->orderBy('ends_on')
                ->get();

            return $sprints->map(function (Sprint $sprint) {
                $issues = ($sprint->snapshot?->snapshot ?? [])['issues'] ?? [];

                $completedPoints = array_sum(array_map(
                    fn ($issue) => $issue['status_category'] === 'done' ? (int) ($issue['estimate_points'] ?? 0) : 0,
                    $issues
                ));

                $totalPoints = array_sum(array_map(fn ($issue) => (int) ($issue['estimate_points'] ?? 0), $issues));

                return [
                    'sprint_id' => $sprint->id,
                    'sprint_name' => $sprint->name,
                    'completed_points' => $completedPoints,
                    'total_points' => $totalPoints,
                ];
            })->toArray();
        });

        return response()->json(['data' => $velocity]);
    }
}
