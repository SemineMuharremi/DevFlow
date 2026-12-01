<?php

namespace App\Modules\Issues\Policies;

use App\Models\User;
use App\Modules\Issues\Models\Issue;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Organizations\Services\OrganizationMembershipService;
use App\Modules\Projects\Models\Project;

class IssuePolicy
{
    public function __construct(private OrganizationMembershipService $memberships) {}

    public function viewAny(User $user): bool
    {
        return true; // project visibility is enforced separately via ProjectPolicy::view.
    }

    public function view(User $user, Issue $issue): bool
    {
        return $user->can('view', $issue->project);
    }

    public function createInProject(User $user, Project $project): bool
    {
        $role = $this->memberships->roleOf($user, $project->organization_id);

        if ($role === null || ! $role->atLeast(OrganizationRole::Developer)) {
            return false;
        }

        return $user->can('view', $project);
    }

    public function update(User $user, Issue $issue): bool
    {
        $role = $this->memberships->roleOf($user, $issue->organization_id);

        if ($role === null || ! $role->atLeast(OrganizationRole::Developer)) {
            return false;
        }

        return $user->can('view', $issue->project);
    }

    public function delete(User $user, Issue $issue): bool
    {
        return $this->memberships->hasAtLeast($user, $issue->organization_id, OrganizationRole::ProjectManager);
    }

    public function manageDependencies(User $user, Issue $issue): bool
    {
        return $this->update($user, $issue);
    }
}
