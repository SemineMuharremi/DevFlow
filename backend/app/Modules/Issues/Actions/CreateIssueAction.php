<?php

namespace App\Modules\Issues\Actions;

use App\Models\User;
use App\Modules\Analytics\Services\AnalyticsCache;
use App\Modules\Issues\Models\Issue;
use App\Modules\Projects\Models\Project;
use App\Support\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;

class CreateIssueAction
{
    public function __construct(private ActivityLogger $activity, private AnalyticsCache $analyticsCache) {}

    public function execute(Project $project, User $reporter, array $data): Issue
    {
        return DB::transaction(function () use ($project, $reporter, $data) {
            $nextNumber = (int) Issue::withoutTenantScope()
                ->where('project_id', $project->id)
                ->lockForUpdate()
                ->max('number') + 1;

            $issue = Issue::create([
                'organization_id' => $project->organization_id,
                'project_id' => $project->id,
                'parent_issue_id' => $data['parent_issue_id'] ?? null,
                'number' => $nextNumber,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'type' => $data['type'],
                'status_id' => $data['status_id'],
                'priority_id' => $data['priority_id'] ?? null,
                'assignee_id' => $data['assignee_id'] ?? null,
                'reporter_id' => $reporter->id,
                'due_date' => $data['due_date'] ?? null,
                'estimate_points' => $data['estimate_points'] ?? null,
            ]);

            if (! empty($data['label_ids'])) {
                $issue->labels()->sync($data['label_ids']);
            }

            $this->activity->record($issue, $project->organization_id, 'created', $reporter->id, [
                'after' => ['title' => $issue->title, 'status_id' => $issue->status_id],
            ]);

            $this->analyticsCache->forgetProjectOverview($project->id);
            $this->analyticsCache->forgetOrganizationOverview($project->organization_id);

            return $issue;
        });
    }
}
