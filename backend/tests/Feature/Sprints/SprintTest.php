<?php

namespace Tests\Feature\Sprints;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use App\Modules\Sprints\Models\Sprint;
use Tests\TestCase;

class SprintTest extends TestCase
{
    public function test_a_project_manager_can_create_a_sprint(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/sprints", [
                'name' => 'Sprint 1', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-14',
            ]);

        $response->assertCreated();
        $response->assertJsonPath('data.status', 'planned');
        $this->assertDatabaseHas('sprints', ['name' => 'Sprint 1', 'project_id' => $project->id]);
    }

    public function test_a_developer_cannot_create_a_sprint(): void
    {
        $organization = Organization::factory()->create();
        $developer = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create();

        $response = $this->actingAs($developer->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/sprints", [
                'name' => 'Sprint 1', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-14',
            ]);

        $response->assertStatus(403);
    }

    public function test_starting_a_sprint_transitions_it_to_active(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $sprint = Sprint::factory()->for($project)->create();

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/sprints/{$sprint->id}/start");

        $response->assertOk();
        $response->assertJsonPath('data.status', 'active');
    }

    public function test_only_one_sprint_can_be_active_per_project(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $alreadyActive = Sprint::factory()->for($project)->create(['status' => 'active']);
        $planned = Sprint::factory()->for($project)->create();

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/sprints/{$planned->id}/start");

        $response->assertStatus(422);
    }

    public function test_closing_a_sprint_writes_an_immutable_snapshot(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $sprint = Sprint::factory()->for($project)->create(['status' => 'active']);
        $status = \App\Modules\Issues\Models\IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $issue = \App\Modules\Issues\Models\Issue::factory()->create([
            'organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id,
            'estimate_points' => 5,
        ]);
        \App\Modules\Sprints\Models\SprintIssue::create(['sprint_id' => $sprint->id, 'issue_id' => $issue->id, 'added_at' => now()]);

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/sprints/{$sprint->id}/close");

        $response->assertOk();
        $response->assertJsonPath('data.status', 'completed');
        $this->assertDatabaseHas('sprint_snapshots', ['sprint_id' => $sprint->id]);
    }

    public function test_cannot_close_a_sprint_that_is_not_active(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $sprint = Sprint::factory()->for($project)->create(); // still planned

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/sprints/{$sprint->id}/close");

        $response->assertStatus(422);
    }
}
