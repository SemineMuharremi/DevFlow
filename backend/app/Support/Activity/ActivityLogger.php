<?php

namespace App\Support\Activity;

use Illuminate\Database\Eloquent\Model;

/**
 * Append-only activity trail for any subject model. Kept outside any one
 * module (Modules/Issues, Modules/Sprints, ...) since multiple modules
 * write to the same log — see docs/04-database-schema.md's activity_logs.
 */
class ActivityLogger
{
    public function record(Model $subject, int $organizationId, string $action, ?int $actorId, array $changes = []): ActivityLog
    {
        return ActivityLog::create([
            'organization_id' => $organizationId,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'actor_id' => $actorId,
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}
