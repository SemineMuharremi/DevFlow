<?php

namespace Tests\Feature\Sprints;

use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use App\Modules\Sprints\Models\Sprint;
use Tests\TestCase;

class SprintIssueTest extends TestCase
{
    public function test_an_issue_can_be_added_to_and_removed_from_a_sprint(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $sprint = Sprint::factory()->for($project)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $issue = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);

        $add = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/sprints/{$sprint->id}/issues", ['issue_id' => $issue->id]);

        $add->assertCreated();
        $this->assertDatabaseHas('sprint_issues', ['sprint_id' => $sprint->id, 'issue_id' => $issue->id, 'removed_at' => null]);

        $remove = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->deleteJson("/api/v1/projects/{$project->id}/sprints/{$sprint->id}/issues/{$issue->id}");

        $remove->assertOk();
        $this->assertDatabaseMissing('sprint_issues', ['sprint_id' => $sprint->id, 'issue_id' => $issue->id, 'removed_at' => null]);
    }

    public function test_an_issue_from_a_different_project_cannot_be_added_to_the_sprint(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $otherProject = Project::factory()->for($organization)->create();
        $sprint = Sprint::factory()->for($project)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $foreignIssue = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $otherProject->id, 'status_id' => $status->id]);

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/sprints/{$sprint->id}/issues", ['issue_id' => $foreignIssue->id]);

        $response->assertStatus(422);
    }

    public function test_the_live_burndown_reflects_issues_currently_in_the_sprint(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $sprint = Sprint::factory()->for($project)->create(['status' => 'active']);
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $issue = Issue::factory()->create([
            'organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id,
            'estimate_points' => 3,
        ]);

        $this->actingAs($pm->user)->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/sprints/{$sprint->id}/issues", ['issue_id' => $issue->id])
            ->assertCreated();

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$project->id}/sprints/{$sprint->id}/burndown");

        $response->assertOk();
        $response->assertJsonPath('data.source', 'live');
        $this->assertCount(1, $response->json('data.issues'));
        $response->assertJsonPath('data.issues.0.estimate_points', 3);
    }
}
