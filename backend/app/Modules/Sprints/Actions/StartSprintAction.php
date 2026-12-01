<?php

namespace App\Modules\Sprints\Actions;

use App\Modules\Sprints\Models\Sprint;
use App\Modules\Sprints\SprintStatus;
use Illuminate\Validation\ValidationException;

class StartSprintAction
{
    public function execute(Sprint $sprint): Sprint
    {
        if ($sprint->status !== SprintStatus::Planned->value) {
            throw ValidationException::withMessages(['status' => ['Only a planned sprint can be started.']]);
        }

        $alreadyActive = Sprint::where('project_id', $sprint->project_id)
            ->where('status', SprintStatus::Active->value)
            ->exists();

        if ($alreadyActive) {
            throw ValidationException::withMessages(['status' => ['This project already has an active sprint.']]);
        }

        $sprint->update(['status' => SprintStatus::Active->value]);

        return $sprint;
    }
}
