<?php

namespace Tests\Feature\Analytics;

use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use Tests\TestCase;

class OrganizationAnalyticsTest extends TestCase
{
    public function test_org_overview_aggregates_issue_counts_across_projects(): void
    {
        $organization = Organization::factory()->create();
        $member = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Owner)->create();

        $projectA = Project::factory()->for($organization)->create(['name' => 'Alpha']);
        $projectB = Project::factory()->for($organization)->create(['name' => 'Beta']);
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);

        Issue::factory()->count(2)->create(['organization_id' => $organization->id, 'project_id' => $projectA->id, 'status_id' => $status->id]);
        Issue::factory()->count(1)->create(['organization_id' => $organization->id, 'project_id' => $projectB->id, 'status_id' => $status->id]);

        $response = $this->actingAs($member->user)
            ->getJson("/api/v1/organizations/{$organization->id}/analytics/overview");

        $response->assertOk();

        $projects = collect($response->json('data.projects'))->keyBy('id');
        $this->assertSame(2, $projects[$projectA->id]['issue_count']);
        $this->assertSame(1, $projects[$projectB->id]['issue_count']);
    }

    public function test_a_non_member_cannot_view_organization_analytics(): void
    {
        $organization = Organization::factory()->create();
        $outsider = \App\Models\User::factory()->create();

        $response = $this->actingAs($outsider)
            ->getJson("/api/v1/organizations/{$organization->id}/analytics/overview");

        $response->assertStatus(403);
    }
}
