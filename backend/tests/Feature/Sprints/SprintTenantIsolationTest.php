<?php

namespace Tests\Feature\Sprints;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use App\Modules\Sprints\Models\Sprint;
use Tests\TestCase;

class SprintTenantIsolationTest extends TestCase
{
    public function test_a_user_cannot_view_a_sprint_belonging_to_another_organization(): void
    {
        $orgA = Organization::factory()->create();
        $projectA = Project::factory()->for($orgA)->create();
        $sprintA = Sprint::factory()->for($projectA)->create();

        $orgB = Organization::factory()->create();
        $userInOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Owner)->create()->user;

        $response = $this->actingAs($userInOrgB)
            ->withHeader('X-Organization-Id', $orgB->id)
            ->getJson("/api/v1/projects/{$projectA->id}/sprints/{$sprintA->id}");

        $this->assertContains($response->getStatusCode(), [403, 404]);
    }

    public function test_a_sprint_cannot_be_fetched_through_a_sibling_project(): void
    {
        $organization = Organization::factory()->create();
        $member = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $projectA = Project::factory()->for($organization)->create();
        $projectB = Project::factory()->for($organization)->create();
        $sprintInA = Sprint::factory()->for($projectA)->create();

        $response = $this->actingAs($member->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$projectB->id}/sprints/{$sprintInA->id}");

        $response->assertStatus(404);
    }
}
