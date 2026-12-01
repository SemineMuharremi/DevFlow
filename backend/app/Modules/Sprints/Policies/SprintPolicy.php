<?php

namespace App\Modules\Sprints\Policies;

use App\Models\User;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Organizations\Services\OrganizationMembershipService;
use App\Modules\Projects\Models\Project;
use App\Modules\Sprints\Models\Sprint;

class SprintPolicy
{
    public function __construct(private OrganizationMembershipService $memberships) {}

    public function view(User $user, Sprint $sprint): bool
    {
        return $user->can('view', $sprint->project);
    }

    public function createInProject(User $user, Project $project): bool
    {
        return $this->canManage($user, $project) && $user->can('view', $project);
    }

    public function manage(User $user, Sprint $sprint): bool
    {
        return $this->canManage($user, $sprint->project) && $user->can('view', $sprint->project);
    }

    private function canManage(User $user, Project $project): bool
    {
        $role = $this->memberships->roleOf($user, $project->organization_id);

        return $role !== null && $role->atLeast(OrganizationRole::ProjectManager);
    }
}
