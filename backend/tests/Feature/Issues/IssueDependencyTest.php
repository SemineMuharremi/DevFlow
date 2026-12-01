<?php

namespace Tests\Feature\Issues;

use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use Tests\TestCase;

class IssueDependencyTest extends TestCase
{
    public function test_an_issue_can_be_marked_as_blocked_by_another(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $a = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);
        $b = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues/{$a->id}/dependencies", [
                'depends_on_issue_id' => $b->id, 'type' => 'blocks',
            ]);

        $response->assertCreated();
        $this->assertDatabaseHas('issue_dependencies', ['issue_id' => $a->id, 'depends_on_issue_id' => $b->id]);
    }

    public function test_an_issue_cannot_depend_on_itself(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $a = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues/{$a->id}/dependencies", [
                'depends_on_issue_id' => $a->id, 'type' => 'blocks',
            ]);

        $response->assertStatus(422);
    }

    public function test_a_circular_blocking_dependency_is_rejected(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $a = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);
        $b = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);

        // A is blocked by B.
        $this->actingAs($pm->user)->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues/{$a->id}/dependencies", [
                'depends_on_issue_id' => $b->id, 'type' => 'blocks',
            ])->assertCreated();

        // B is blocked by A would create a cycle.
        $response = $this->actingAs($pm->user)->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues/{$b->id}/dependencies", [
                'depends_on_issue_id' => $a->id, 'type' => 'blocks',
            ]);

        $response->assertStatus(422);
    }

    public function test_a_dependency_cannot_reference_an_issue_from_another_project(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $projectA = Project::factory()->for($organization)->create();
        $projectB = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $a = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $projectA->id, 'status_id' => $status->id]);
        $foreign = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $projectB->id, 'status_id' => $status->id]);

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$projectA->id}/issues/{$a->id}/dependencies", [
                'depends_on_issue_id' => $foreign->id, 'type' => 'blocks',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['depends_on_issue_id']);
    }

    public function test_an_issues_dependencies_can_be_listed_in_both_directions(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $a = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);
        $b = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);
        $c = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);

        // A depends on (is blocked by) B; C depends on (is blocked by) A.
        $this->actingAs($pm->user)->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues/{$a->id}/dependencies", ['depends_on_issue_id' => $b->id, 'type' => 'blocks'])
            ->assertCreated();
        $this->actingAs($pm->user)->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues/{$c->id}/dependencies", ['depends_on_issue_id' => $a->id, 'type' => 'blocks'])
            ->assertCreated();

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$project->id}/issues/{$a->id}/dependencies");

        $response->assertOk();
        $this->assertCount(1, $response->json('data.outgoing'));
        $this->assertSame($b->id, $response->json('data.outgoing.0.issue.id'));
        $this->assertCount(1, $response->json('data.incoming'));
        $this->assertSame($c->id, $response->json('data.incoming.0.issue.id'));
    }

    public function test_listing_dependencies_through_a_sibling_project_returns_404(): void
    {
        $organization = Organization::factory()->create();
        $member = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $projectA = Project::factory()->for($organization)->create();
        $projectB = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $issueInA = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $projectA->id, 'status_id' => $status->id]);

        $response = $this->actingAs($member->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$projectB->id}/issues/{$issueInA->id}/dependencies");

        $response->assertStatus(404);
    }
}
