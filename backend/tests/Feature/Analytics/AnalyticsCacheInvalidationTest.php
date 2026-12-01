<?php

namespace Tests\Feature\Analytics;

use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use Tests\TestCase;

class AnalyticsCacheInvalidationTest extends TestCase
{
    public function test_a_newly_created_issue_is_immediately_reflected_in_the_overview_despite_caching(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);

        // Warm the cache with zero issues.
        $before = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$project->id}/analytics/overview");
        $before->assertOk();
        $this->assertSame(0, array_sum(array_column($before->json('data.status_breakdown'), 'count')));

        $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues", [
                'title' => 'New issue', 'type' => 'task', 'status_id' => $status->id,
            ])->assertCreated();

        $after = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$project->id}/analytics/overview");

        $after->assertOk();
        $this->assertSame(1, array_sum(array_column($after->json('data.status_breakdown'), 'count')));
    }

    public function test_the_org_overview_reflects_a_newly_created_project_despite_caching(): void
    {
        $organization = Organization::factory()->create();
        $owner = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Owner)->create();

        $before = $this->actingAs($owner->user)->getJson("/api/v1/organizations/{$organization->id}/analytics/overview");
        $before->assertOk();
        $this->assertCount(0, $before->json('data.projects'));

        $this->actingAs($owner->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson('/api/v1/projects', ['name' => 'New Project', 'key' => 'NEW'])
            ->assertCreated();

        $after = $this->actingAs($owner->user)->getJson("/api/v1/organizations/{$organization->id}/analytics/overview");
        $after->assertOk();
        $this->assertCount(1, $after->json('data.projects'));
    }
}
