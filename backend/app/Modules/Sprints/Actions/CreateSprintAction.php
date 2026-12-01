<?php

namespace App\Modules\Sprints\Actions;

use App\Modules\Projects\Models\Project;
use App\Modules\Sprints\Models\Sprint;
use App\Modules\Sprints\SprintStatus;

class CreateSprintAction
{
    public function execute(Project $project, array $data): Sprint
    {
        return Sprint::create([
            'project_id' => $project->id,
            'name' => $data['name'],
            'goal' => $data['goal'] ?? null,
            'status' => SprintStatus::Planned->value,
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
        ]);
    }
}
