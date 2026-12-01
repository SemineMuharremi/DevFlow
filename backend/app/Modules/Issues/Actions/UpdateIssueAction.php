<?php

namespace App\Modules\Issues\Actions;

use App\Models\User;
use App\Modules\Analytics\Services\AnalyticsCache;
use App\Modules\Collaboration\Jobs\SendNotificationJob;
use App\Modules\Issues\Models\Issue;
use App\Support\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;

class UpdateIssueAction
{
    /** Fields worth recording per-field in the activity log (noisy fields like description are skipped). */
    private const TRACKED_FIELDS = ['title', 'status_id', 'priority_id', 'assignee_id', 'due_date', 'type'];

    public function __construct(private ActivityLogger $activity, private AnalyticsCache $analyticsCache) {}

    public function execute(Issue $issue, User $actor, array $data): Issue
    {
        return DB::transaction(function () use ($issue, $actor, $data) {
            $before = $issue->only(self::TRACKED_FIELDS);

            if (array_key_exists('label_ids', $data)) {
                $issue->labels()->sync($data['label_ids']);
                unset($data['label_ids']);
            }

            $issue->update($data);

            $after = $issue->only(self::TRACKED_FIELDS);
            $changed = array_filter($after, fn ($value, $key) => $before[$key] !== $value, ARRAY_FILTER_USE_BOTH);

            if ($changed !== []) {
                $this->activity->record($issue, $issue->organization_id, 'updated', $actor->id, [
                    'before' => array_intersect_key($before, $changed),
                    'after' => $changed,
                ]);
            }

            if (array_key_exists('assignee_id', $changed) && $issue->assignee_id && $issue->assignee_id !== $actor->id) {
                SendNotificationJob::dispatch($issue->assignee_id, $issue->organization_id, 'issue.assigned', [
                    'issue_id' => $issue->id,
                    'assigned_by' => $actor->id,
                ]);
            }

            if ($changed !== []) {
                $this->analyticsCache->forgetProjectOverview($issue->project_id);
                $this->analyticsCache->forgetOrganizationOverview($issue->organization_id);
            }

            return $issue;
        });
    }
}
