<?php

namespace App\Modules\Issues\Listeners;

use App\Modules\Issues\Models\IssuePriority;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Issues\StatusCategory;
use App\Modules\Organizations\Events\OrganizationCreated;

/**
 * Every new org needs a usable set of statuses/priorities before anyone can
 * create an issue — see docs/09-roadmap.md Milestone 2 exit criteria.
 */
class SeedDefaultReferenceData
{
    public function handle(OrganizationCreated $event): void
    {
        $organizationId = $event->organization->id;

        $statuses = [
            ['name' => 'Backlog', 'category' => StatusCategory::Backlog->value, 'position' => 0],
            ['name' => 'To Do', 'category' => StatusCategory::Todo->value, 'position' => 1],
            ['name' => 'In Progress', 'category' => StatusCategory::InProgress->value, 'position' => 2],
            ['name' => 'Done', 'category' => StatusCategory::Done->value, 'position' => 3],
            ['name' => 'Cancelled', 'category' => StatusCategory::Cancelled->value, 'position' => 4],
        ];

        foreach ($statuses as $status) {
            IssueStatus::create($status + ['organization_id' => $organizationId]);
        }

        $priorities = [
            ['name' => 'Low', 'level' => 1],
            ['name' => 'Medium', 'level' => 2],
            ['name' => 'High', 'level' => 3],
            ['name' => 'Urgent', 'level' => 4],
        ];

        foreach ($priorities as $priority) {
            IssuePriority::create($priority + ['organization_id' => $organizationId]);
        }
    }
}
