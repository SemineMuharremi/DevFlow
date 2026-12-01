<?php

namespace App\Modules\Issues\Actions;

use App\Modules\Issues\DependencyType;
use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssueDependency;
use Illuminate\Validation\ValidationException;

class AddIssueDependencyAction
{
    public function execute(Issue $issue, Issue $dependsOn, DependencyType $type): IssueDependency
    {
        if ($issue->is($dependsOn)) {
            throw ValidationException::withMessages(['depends_on_issue_id' => ['An issue cannot depend on itself.']]);
        }

        if ($type === DependencyType::Blocks && $this->wouldCreateCycle($issue, $dependsOn)) {
            throw ValidationException::withMessages(['depends_on_issue_id' => ['This would create a circular dependency.']]);
        }

        return IssueDependency::create([
            'issue_id' => $issue->id,
            'depends_on_issue_id' => $dependsOn->id,
            'type' => $type->value,
        ]);
    }

    /** Walks the "blocks" chain from $dependsOn to see if it eventually leads back to $issue. */
    private function wouldCreateCycle(Issue $issue, Issue $dependsOn, array $seen = []): bool
    {
        if (in_array($dependsOn->id, $seen, true)) {
            return false;
        }

        $seen[] = $dependsOn->id;

        $next = IssueDependency::where('issue_id', $dependsOn->id)
            ->where('type', DependencyType::Blocks->value)
            ->pluck('depends_on_issue_id');

        foreach ($next as $nextId) {
            if ($nextId === $issue->id) {
                return true;
            }

            $nextIssue = Issue::find($nextId);

            if ($nextIssue && $this->wouldCreateCycle($issue, $nextIssue, $seen)) {
                return true;
            }
        }

        return false;
    }
}
