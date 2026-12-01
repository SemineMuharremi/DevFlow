<?php

namespace Tests\Feature\Issues;

use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use Tests\TestCase;

class IssueTenantIsolationTest extends TestCase
{
    public function test_a_user_cannot_view_an_issue_belonging_to_another_organization(): void
    {
        $orgA = Organization::factory()->create();
        $projectA = Project::factory()->for($orgA)->create();
        $statusA = IssueStatus::factory()->create(['organization_id' => $orgA->id]);
        $issueA = Issue::factory()->create(['organization_id' => $orgA->id, 'project_id' => $projectA->id, 'status_id' => $statusA->id]);

        $orgB = Organization::factory()->create();
        $userInOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Owner)->create()->user;

        $response = $this->actingAs($userInOrgB)
            ->withHeader('X-Organization-Id', $orgB->id)
            ->getJson("/api/v1/projects/{$projectA->id}/issues/{$issueA->id}");

        // Caught at either layer (see docs/03-architecture.md §3): never a 200 with cross-tenant data.
        $this->assertContains($response->getStatusCode(), [403, 404]);
    }

    public function test_an_organization_reference_data_endpoint_rejects_a_foreign_org_id_via_the_header(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        $adminOfOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Admin)->create();

        $response = $this->actingAs($adminOfOrgB->user)
            ->getJson("/api/v1/organizations/{$orgA->id}/statuses");

        $response->assertStatus(403);
    }

    public function test_listing_issues_never_returns_another_organizations_issues(): void
    {
        $orgA = Organization::factory()->create();
        $projectA = Project::factory()->for($orgA)->create();
        $statusA = IssueStatus::factory()->create(['organization_id' => $orgA->id]);
        Issue::factory()->count(3)->create(['organization_id' => $orgA->id, 'project_id' => $projectA->id, 'status_id' => $statusA->id]);

        $orgB = Organization::factory()->create();
        $userInOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Owner)->create()->user;
        $projectB = Project::factory()->for($orgB)->create();
        $statusB = IssueStatus::factory()->create(['organization_id' => $orgB->id]);
        Issue::factory()->create(['organization_id' => $orgB->id, 'project_id' => $projectB->id, 'status_id' => $statusB->id]);

        $response = $this->actingAs($userInOrgB)
            ->withHeader('X-Organization-Id', $orgB->id)
            ->getJson("/api/v1/projects/{$projectB->id}/issues");

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_an_issue_cannot_be_fetched_through_a_sibling_project_in_the_same_organization(): void
    {
        $organization = Organization::factory()->create();
        $member = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $projectA = Project::factory()->for($organization)->create();
        $projectB = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $issueInA = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $projectA->id, 'status_id' => $status->id]);

        $response = $this->actingAs($member->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$projectB->id}/issues/{$issueInA->id}");

        $response->assertStatus(404);
    }
}
