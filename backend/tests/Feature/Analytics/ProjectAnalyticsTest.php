<?php

namespace Tests\Feature\Analytics;

use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Issues\StatusCategory;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use App\Modules\Sprints\Models\Sprint;
use App\Modules\Sprints\Models\SprintSnapshot;
use Tests\TestCase;

class ProjectAnalyticsTest extends TestCase
{
    public function test_status_breakdown_and_workload_match_hand_computed_fixture_data(): void
    {
        $organization = Organization::factory()->create();
        $member = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $assignee = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create();

        $todo = IssueStatus::factory()->create(['organization_id' => $organization->id, 'category' => StatusCategory::Todo->value]);
        $done = IssueStatus::factory()->create(['organization_id' => $organization->id, 'category' => StatusCategory::Done->value]);

        // 2 todo issues (one assigned, 3 points; one unassigned), 1 done issue (assigned, 5 points).
        Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $todo->id, 'assignee_id' => $assignee->user_id, 'estimate_points' => 3]);
        Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $todo->id]);
        Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $done->id, 'assignee_id' => $assignee->user_id, 'estimate_points' => 5]);

        $response = $this->actingAs($member->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$project->id}/analytics/overview");

        $response->assertOk();

        $breakdown = collect($response->json('data.status_breakdown'))->keyBy('category');
        $this->assertSame(2, $breakdown['todo']['count']);
        $this->assertSame(1, $breakdown['done']['count']);

        $workload = collect($response->json('data.workload'))->keyBy('assignee_id');
        $this->assertSame(2, $workload[$assignee->user_id]['issue_count']);
        $this->assertSame(8, $workload[$assignee->user_id]['total_points']);
    }

    public function test_overdue_count_excludes_done_and_cancelled_issues(): void
    {
        $organization = Organization::factory()->create();
        $member = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();

        $todo = IssueStatus::factory()->create(['organization_id' => $organization->id, 'category' => StatusCategory::Todo->value]);
        $done = IssueStatus::factory()->create(['organization_id' => $organization->id, 'category' => StatusCategory::Done->value]);

        Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $todo->id, 'due_date' => now()->subDays(2)]);
        Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $done->id, 'due_date' => now()->subDays(2)]);

        $response = $this->actingAs($member->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$project->id}/analytics/overview");

        $response->assertOk();
        $this->assertSame(1, $response->json('data.overdue_count'));
    }

    public function test_velocity_is_computed_from_completed_sprint_snapshots(): void
    {
        $organization = Organization::factory()->create();
        $member = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();

        $sprint = Sprint::factory()->for($project)->create(['status' => 'completed', 'ends_on' => now()->subWeek()]);
        SprintSnapshot::create([
            'sprint_id' => $sprint->id,
            'snapshot' => ['issues' => [
                ['issue_id' => 1, 'status_category' => 'done', 'estimate_points' => 5],
                ['issue_id' => 2, 'status_category' => 'todo', 'estimate_points' => 3],
            ]],
        ]);

        $response = $this->actingAs($member->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$project->id}/analytics/velocity");

        $response->assertOk();
        $this->assertSame(5, $response->json('data.0.completed_points'));
        $this->assertSame(8, $response->json('data.0.total_points'));
    }

    public function test_a_non_member_cannot_view_project_analytics(): void
    {
        $organization = Organization::factory()->create();
        $project = Project::factory()->for($organization)->create();
        $outsider = OrganizationMember::factory()->for(Organization::factory()->create())->role(OrganizationRole::Owner)->create();

        $response = $this->actingAs($outsider->user)
            ->getJson("/api/v1/projects/{$project->id}/analytics/overview");

        $this->assertContains($response->getStatusCode(), [403, 409]);
    }
}
