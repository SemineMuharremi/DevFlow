<?php

namespace Tests\Feature\Issues;

use App\Modules\Issues\Models\IssuePriority;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Issues\Models\Label;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use Tests\TestCase;

class IssueTest extends TestCase
{
    public function test_a_developer_can_create_an_issue_in_a_project_they_are_a_member_of(): void
    {
        $organization = Organization::factory()->create();
        $developer = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create();
        $project->members()->attach($developer->user_id);
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);

        $response = $this->actingAs($developer->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues", [
                'title' => 'Fix login bug',
                'type' => 'bug',
                'status_id' => $status->id,
            ]);

        $response->assertCreated();
        $response->assertJsonPath('data.title', 'Fix login bug');
        $response->assertJsonPath('data.number', 1);
        $this->assertDatabaseHas('issues', ['title' => 'Fix login bug', 'project_id' => $project->id, 'reporter_id' => $developer->user_id]);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $response->json('data.id'), 'action' => 'created']);
    }

    public function test_a_viewer_cannot_create_an_issue(): void
    {
        $organization = Organization::factory()->create();
        $viewer = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Viewer)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);

        $response = $this->actingAs($viewer->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues", [
                'title' => 'Should fail', 'type' => 'task', 'status_id' => $status->id,
            ]);

        $response->assertStatus(403);
    }

    public function test_issue_numbers_increment_per_project(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);

        $payload = fn () => [
            'title' => 'Issue', 'type' => 'task', 'status_id' => $status->id,
        ];

        $first = $this->actingAs($pm->user)->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues", $payload());
        $second = $this->actingAs($pm->user)->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues", $payload());

        $this->assertSame(1, $first->json('data.number'));
        $this->assertSame(2, $second->json('data.number'));
        $this->assertSame("{$project->key}-1", $first->json('data.code'));
    }

    public function test_updating_an_issue_status_is_recorded_in_the_activity_log(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $statusA = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $statusB = IssueStatus::factory()->create(['organization_id' => $organization->id]);

        $created = $this->actingAs($pm->user)->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues", [
                'title' => 'Issue', 'type' => 'task', 'status_id' => $statusA->id,
            ]);
        $issueId = $created->json('data.id');

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->patchJson("/api/v1/projects/{$project->id}/issues/{$issueId}", ['status_id' => $statusB->id]);

        $response->assertOk();
        $response->assertJsonPath('data.status.id', $statusB->id);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $issueId, 'action' => 'updated']);
    }

    public function test_a_restricted_projects_issues_are_hidden_from_non_members(): void
    {
        $organization = Organization::factory()->create();
        $outsider = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create(['is_restricted' => true]);
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $issue = \App\Modules\Issues\Models\Issue::factory()->create([
            'organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id,
        ]);

        $response = $this->actingAs($outsider->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$project->id}/issues/{$issue->id}");

        $response->assertStatus(403);
    }

    public function test_issues_can_be_filtered_by_status_and_sorted_by_due_date(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $statusA = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $statusB = IssueStatus::factory()->create(['organization_id' => $organization->id]);

        \App\Modules\Issues\Models\Issue::factory()->create([
            'organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $statusA->id,
            'due_date' => '2026-12-10',
        ]);
        \App\Modules\Issues\Models\Issue::factory()->create([
            'organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $statusA->id,
            'due_date' => '2026-12-01',
        ]);
        \App\Modules\Issues\Models\Issue::factory()->create([
            'organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $statusB->id,
        ]);

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$project->id}/issues?filter[status_id]={$statusA->id}&sort=due_date");

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
        $this->assertSame('2026-12-01', $response->json('data.0.due_date'));
    }

    public function test_labels_can_be_attached_to_an_issue(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $label = Label::factory()->create(['organization_id' => $organization->id]);

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues", [
                'title' => 'Issue', 'type' => 'task', 'status_id' => $status->id, 'label_ids' => [$label->id],
            ]);

        $response->assertCreated();
        $this->assertDatabaseHas('issue_labels', ['issue_id' => $response->json('data.id'), 'label_id' => $label->id]);
    }

    public function test_a_subtask_references_its_parent_issue(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $parent = \App\Modules\Issues\Models\Issue::factory()->create([
            'organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id,
        ]);

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues", [
                'title' => 'Subtask', 'type' => 'task', 'status_id' => $status->id, 'parent_issue_id' => $parent->id,
            ]);

        $response->assertCreated();
        $response->assertJsonPath('data.parent_issue_id', $parent->id);
    }
}
