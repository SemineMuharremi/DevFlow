<?php

namespace Tests\Feature\Organizations;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use Tests\TestCase;

/**
 * Dedicated cross-tenant isolation suite (docs/10-testing-strategy.md):
 * a user in Org B must never be able to read or act on Org A's resources,
 * including by guessing/incrementing an id. Grows alongside every module
 * that owns tenant-scoped data.
 */
class TenantIsolationTest extends TestCase
{
    public function test_a_user_cannot_view_an_organization_they_do_not_belong_to(): void
    {
        $orgA = Organization::factory()->create();
        OrganizationMember::factory()->for($orgA)->role(OrganizationRole::Owner)->create();

        $orgB = Organization::factory()->create();
        $userInOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Owner)->create()->user;

        $this->actingAs($userInOrgB)
            ->getJson("/api/v1/organizations/{$orgA->id}")
            ->assertStatus(403);
    }

    public function test_a_user_cannot_list_members_of_an_organization_they_do_not_belong_to(): void
    {
        $orgA = Organization::factory()->create();
        OrganizationMember::factory()->for($orgA)->role(OrganizationRole::Owner)->create();

        $orgB = Organization::factory()->create();
        $userInOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Owner)->create()->user;

        $this->actingAs($userInOrgB)
            ->getJson("/api/v1/organizations/{$orgA->id}/members")
            ->assertStatus(403);
    }

    public function test_a_user_cannot_modify_a_member_role_in_an_organization_they_do_not_belong_to(): void
    {
        $orgA = Organization::factory()->create();
        $targetMember = OrganizationMember::factory()->for($orgA)->role(OrganizationRole::Developer)->create();

        $orgB = Organization::factory()->create();
        $attacker = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Owner)->create()->user;

        $this->actingAs($attacker)
            ->patchJson("/api/v1/organizations/{$orgA->id}/members/{$targetMember->id}", ['role' => 'admin'])
            ->assertStatus(403);

        $this->assertDatabaseHas('organization_members', [
            'id' => $targetMember->id,
            'role' => 'developer',
        ]);
    }

    public function test_a_member_cannot_act_on_another_organizations_member_row_even_via_their_own_org_path(): void
    {
        // Route-model-binding-through-parent guard (docs/03-architecture.md §3):
        // {organization}/members/{member} must verify the member actually
        // belongs to that organization, not just that the caller does.
        $orgA = Organization::factory()->create();
        $adminOfOrgA = OrganizationMember::factory()->for($orgA)->role(OrganizationRole::Admin)->create();

        $orgB = Organization::factory()->create();
        $memberOfOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Developer)->create();

        $response = $this->actingAs($adminOfOrgA->user)
            ->patchJson("/api/v1/organizations/{$orgA->id}/members/{$memberOfOrgB->id}", ['role' => 'admin']);

        $response->assertStatus(404);

        $this->assertDatabaseHas('organization_members', [
            'id' => $memberOfOrgB->id,
            'role' => 'developer',
        ]);
    }

    public function test_a_user_cannot_accept_an_invitation_addressed_to_someone_else_to_join_an_unrelated_org(): void
    {
        $orgA = Organization::factory()->create();
        $invitation = \App\Modules\Organizations\Models\OrganizationInvitation::factory()->for($orgA)->create([
            'email' => 'victim@example.com',
            'token' => 'victim-token',
        ]);

        $attacker = User::factory()->create(['email' => 'attacker@example.com']);

        $this->actingAs($attacker)
            ->postJson("/api/v1/invitations/{$invitation->token}/accept")
            ->assertStatus(422);

        $this->assertDatabaseMissing('organization_members', [
            'organization_id' => $orgA->id,
            'user_id' => $attacker->id,
        ]);
    }
}
