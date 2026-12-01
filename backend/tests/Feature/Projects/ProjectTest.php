<?php

namespace Tests\Feature\Projects;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    public function test_a_project_manager_can_create_a_project(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson('/api/v1/projects', [
                'name' => 'Website Revamp',
                'key' => 'WEB',
            ]);

        $response->assertCreated();
        $response->assertJsonPath('data.key', 'WEB');
        $this->assertDatabaseHas('projects', ['organization_id' => $organization->id, 'key' => 'WEB']);
        // Creator is auto-added as a project member.
        $this->assertDatabaseHas('project_members', ['user_id' => $pm->user_id]);
    }

    public function test_a_developer_cannot_create_a_project(): void
    {
        $organization = Organization::factory()->create();
        $developer = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();

        $response = $this->actingAs($developer->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson('/api/v1/projects', ['name' => 'Website Revamp', 'key' => 'WEB']);

        $response->assertStatus(403);
    }

    public function test_requests_without_an_organization_header_are_rejected(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();

        $response = $this->actingAs($pm->user)->postJson('/api/v1/projects', ['name' => 'X', 'key' => 'X']);

        $response->assertStatus(409);
        $response->assertJsonPath('code', 'organization_context_required');
    }

    public function test_a_restricted_project_is_hidden_from_non_member_developers(): void
    {
        $organization = Organization::factory()->create();
        $restricted = Project::factory()->for($organization)->create(['is_restricted' => true]);
        $outsiderDeveloper = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();

        $response = $this->actingAs($outsiderDeveloper->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$restricted->id}");

        $response->assertStatus(403);
    }

    public function test_an_org_admin_can_always_view_a_restricted_project(): void
    {
        $organization = Organization::factory()->create();
        $restricted = Project::factory()->for($organization)->create(['is_restricted' => true]);
        $admin = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Admin)->create();

        $response = $this->actingAs($admin->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$restricted->id}");

        $response->assertOk();
    }

    public function test_a_restricted_project_is_visible_to_an_explicit_member(): void
    {
        $organization = Organization::factory()->create();
        $restricted = Project::factory()->for($organization)->create(['is_restricted' => true]);
        $member = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $restricted->members()->attach($member->user_id);

        $response = $this->actingAs($member->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson("/api/v1/projects/{$restricted->id}");

        $response->assertOk();
    }

    public function test_project_keys_are_unique_per_organization(): void
    {
        $organization = Organization::factory()->create();
        Project::factory()->for($organization)->create(['key' => 'ENG']);
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Owner)->create();

        $response = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson('/api/v1/projects', ['name' => 'Engineering 2', 'key' => 'ENG']);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['key']);
    }
}
