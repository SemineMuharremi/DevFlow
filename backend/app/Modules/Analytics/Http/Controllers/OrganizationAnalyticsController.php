<?php

namespace App\Modules\Analytics\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Services\AnalyticsCache;
use App\Modules\Issues\Models\Issue;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationMembershipService;
use App\Modules\Projects\Models\Project;
use Illuminate\Http\Request;

class OrganizationAnalyticsController extends Controller
{
    public function overview(Request $request, Organization $organization, OrganizationMembershipService $memberships, AnalyticsCache $cache)
    {
        abort_unless($memberships->isMember($request->user(), $organization), 403);

        $data = $cache->rememberOrganizationOverview($organization->id, function () use ($organization) {
            $projects = Project::withoutTenantScope()
                ->where('organization_id', $organization->id)
                ->withCount('members')
                ->get(['id', 'name', 'key']);

            $statusBreakdown = Issue::withoutTenantScope()
                ->where('issues.organization_id', $organization->id)
                ->join('issue_statuses', 'issues.status_id', '=', 'issue_statuses.id')
                ->selectRaw('issue_statuses.category, count(*) as count')
                ->groupBy('issue_statuses.category')
                ->get()
                ->toArray();

            $issueCountsByProject = Issue::withoutTenantScope()
                ->where('organization_id', $organization->id)
                ->selectRaw('project_id, count(*) as count')
                ->groupBy('project_id')
                ->pluck('count', 'project_id');

            $projectsWithCounts = $projects->map(fn (Project $project) => [
                'id' => $project->id,
                'name' => $project->name,
                'key' => $project->key,
                'member_count' => $project->members_count,
                'issue_count' => $issueCountsByProject[$project->id] ?? 0,
            ])->toArray();

            return [
                'organization_id' => $organization->id,
                'projects' => $projectsWithCounts,
                'status_breakdown' => $statusBreakdown,
            ];
        });

        return response()->json(['data' => $data]);
    }
}
