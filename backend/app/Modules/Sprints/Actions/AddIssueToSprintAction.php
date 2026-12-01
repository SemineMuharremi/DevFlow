<?php

namespace App\Modules\Sprints\Actions;

use App\Modules\Issues\Models\Issue;
use App\Modules\Sprints\Models\Sprint;
use App\Modules\Sprints\Models\SprintIssue;
use Illuminate\Validation\ValidationException;

class AddIssueToSprintAction
{
    public function execute(Sprint $sprint, Issue $issue): SprintIssue
    {
        if ($issue->project_id !== $sprint->project_id) {
            throw ValidationException::withMessages(['issue_id' => ['This issue does not belong to the sprint\'s project.']]);
        }

        $existing = $sprint->activeSprintIssues()->where('issue_id', $issue->id)->first();

        if ($existing) {
            return $existing;
        }

        return SprintIssue::create([
            'sprint_id' => $sprint->id,
            'issue_id' => $issue->id,
            'added_at' => now(),
        ]);
    }
}
