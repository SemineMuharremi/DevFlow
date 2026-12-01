<?php

namespace App\Modules\Sprints\Actions;

use App\Modules\Analytics\Services\AnalyticsCache;
use App\Modules\Sprints\Models\Sprint;
use App\Modules\Sprints\Models\SprintSnapshot;
use App\Modules\Sprints\SprintStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseSprintAction
{
    public function __construct(private AnalyticsCache $analyticsCache) {}

    public function execute(Sprint $sprint): Sprint
    {
        if ($sprint->status !== SprintStatus::Active->value) {
            throw ValidationException::withMessages(['status' => ['Only an active sprint can be closed.']]);
        }

        return DB::transaction(function () use ($sprint) {
            $issues = $sprint->activeSprintIssues()
                ->with('issue.status')
                ->get()
                ->map(fn ($sprintIssue) => [
                    'issue_id' => $sprintIssue->issue_id,
                    'status_id' => $sprintIssue->issue->status_id,
                    'status_category' => $sprintIssue->issue->status->category,
                    'estimate_points' => $sprintIssue->issue->estimate_points,
                ])
                ->values()
                ->all();

            SprintSnapshot::create([
                'sprint_id' => $sprint->id,
                'snapshot' => ['issues' => $issues, 'closed_at' => now()->toIso8601String()],
            ]);

            $sprint->update(['status' => SprintStatus::Completed->value]);

            $this->analyticsCache->forgetProjectOverview($sprint->project_id);

            return $sprint;
        });
    }
}
