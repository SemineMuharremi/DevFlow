<?php

namespace Tests\Feature\Issues;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use Tests\TestCase;

class ReferenceDataTest extends TestCase
{
    public function test_creating_an_organization_seeds_default_statuses_and_priorities(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/organizations', ['name' => 'Acme Inc']);
        $organization = Organization::where('name', 'Acme Inc')->first();

        $this->assertDatabaseHas('issue_statuses', ['organization_id' => $organization->id, 'name' => 'Backlog']);
        $this->assertDatabaseHas('issue_statuses', ['organization_id' => $organization->id, 'name' => 'Done']);
        $this->assertDatabaseHas('issue_priorities', ['organization_id' => $organization->id, 'name' => 'Urgent']);
    }

    public function test_an_admin_can_create_a_custom_status_but_a_developer_cannot(): void
    {
        $organization = Organization::factory()->create();
        $admin = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Admin)->create();
        $developer = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();

        $this->actingAs($developer->user)
            ->postJson("/api/v1/organizations/{$organization->id}/statuses", [
                'name' => 'In Review', 'category' => 'in_progress', 'position' => 5,
            ])
            ->assertStatus(403);

        $response = $this->actingAs($admin->user)
            ->postJson("/api/v1/organizations/{$organization->id}/statuses", [
                'name' => 'In Review', 'category' => 'in_progress', 'position' => 5,
            ]);

        $response->assertCreated();
        $this->assertDatabaseHas('issue_statuses', ['organization_id' => $organization->id, 'name' => 'In Review']);
    }

    public function test_status_names_are_unique_per_organization(): void
    {
        $organization = Organization::factory()->create();
        $admin = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Admin)->create();
        \App\Modules\Issues\Models\IssueStatus::factory()->create(['organization_id' => $organization->id, 'name' => 'Backlog']);

        $response = $this->actingAs($admin->user)
            ->postJson("/api/v1/organizations/{$organization->id}/statuses", [
                'name' => 'Backlog', 'category' => 'backlog',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    public function test_a_member_of_another_organization_cannot_manage_labels_via_a_foreign_org_id(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        $adminOfOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Admin)->create();

        $response = $this->actingAs($adminOfOrgB->user)
            ->postJson("/api/v1/organizations/{$orgA->id}/labels", ['name' => 'bug', 'color' => '#ff0000']);

        $response->assertStatus(403);
    }

    public function test_an_admin_can_delete_a_label(): void
    {
        $organization = Organization::factory()->create();
        $admin = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Admin)->create();
        $label = \App\Modules\Issues\Models\Label::factory()->create(['organization_id' => $organization->id]);

        $response = $this->actingAs($admin->user)
            ->deleteJson("/api/v1/organizations/{$organization->id}/labels/{$label->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('labels', ['id' => $label->id]);
    }
}
