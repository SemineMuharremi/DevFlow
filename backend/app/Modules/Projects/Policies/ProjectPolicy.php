<?php

namespace App\Modules\Projects\Policies;

use App\Models\User;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Organizations\Services\OrganizationMembershipService;
use App\Modules\Projects\Models\Project;

class ProjectPolicy
{
    public function __construct(private OrganizationMembershipService $memberships) {}

    public function viewAny(User $user): bool
    {
        return true; // tenant scope + index query already restrict to the active org.
    }

    public function view(User $user, Project $project): bool
    {
        $role = $this->memberships->roleOf($user, $project->organization_id);

        if ($role === null) {
            return false;
        }

        if ($role->atLeast(OrganizationRole::Admin)) {
            return true;
        }

        if (! $project->is_restricted) {
            return true;
        }

        return $project->members()->whereKey($user->id)->exists();
    }

    public function create(User $user): bool
    {
        // Needs an active org context; checked against the org from the request in the Form Request.
        return true;
    }

    public function createInOrganization(User $user, int $organizationId): bool
    {
        $role = $this->memberships->roleOf($user, $organizationId);

        return $role !== null && $role->atLeast(OrganizationRole::ProjectManager);
    }

    public function update(User $user, Project $project): bool
    {
        return $this->canManage($user, $project);
    }

    public function delete(User $user, Project $project): bool
    {
        $role = $this->memberships->roleOf($user, $project->organization_id);

        return $role !== null && $role->atLeast(OrganizationRole::Admin);
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $this->canManage($user, $project);
    }

    private function canManage(User $user, Project $project): bool
    {
        $role = $this->memberships->roleOf($user, $project->organization_id);

        if ($role === null) {
            return false;
        }

        if ($role->atLeast(OrganizationRole::Admin)) {
            return true;
        }

        return $role->atLeast(OrganizationRole::ProjectManager)
            && $project->members()->whereKey($user->id)->exists();
    }
}
