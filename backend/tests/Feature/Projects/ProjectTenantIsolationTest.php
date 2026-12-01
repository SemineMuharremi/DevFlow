<?php

namespace Tests\Feature\Projects;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use Tests\TestCase;

class ProjectTenantIsolationTest extends TestCase
{
    public function test_a_user_cannot_view_a_project_belonging_to_another_organization(): void
    {
        $orgA = Organization::factory()->create();
        $projectInOrgA = Project::factory()->for($orgA)->create();

        $orgB = Organization::factory()->create();
        $userInOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Owner)->create()->user;

        $response = $this->actingAs($userInOrgB)
            ->withHeader('X-Organization-Id', $orgB->id)
            ->getJson("/api/v1/projects/{$projectInOrgA->id}");

        // Route-model binding resolves before the tenant-scope global scope
        // is populated (middleware ordering), so this is caught by layer 2
        // (the Policy's explicit organization_id re-check) rather than
        // layer 1 hiding the row outright — exactly the defense-in-depth
        // docs/03-architecture.md §3 describes: either layer stops it,
        // never a 200 with cross-tenant data.
        $response->assertStatus(403);
    }

    public function test_listing_projects_never_returns_another_organizations_projects(): void
    {
        $orgA = Organization::factory()->create();
        Project::factory()->for($orgA)->count(3)->create();

        $orgB = Organization::factory()->create();
        $userInOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Owner)->create()->user;
        Project::factory()->for($orgB)->create();

        $response = $this->actingAs($userInOrgB)
            ->withHeader('X-Organization-Id', $orgB->id)
            ->getJson('/api/v1/projects');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_a_user_cannot_use_a_header_for_an_organization_they_do_not_belong_to(): void
    {
        $orgA = Organization::factory()->create();
        OrganizationMember::factory()->for($orgA)->role(OrganizationRole::Owner)->create();

        $orgB = Organization::factory()->create();
        $userInOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Owner)->create()->user;

        // userInOrgB tries to claim orgA's context via the header directly.
        $response = $this->actingAs($userInOrgB)
            ->withHeader('X-Organization-Id', $orgA->id)
            ->getJson('/api/v1/projects');

        $response->assertStatus(409);
        $response->assertJsonPath('code', 'organization_context_required');
    }
}
