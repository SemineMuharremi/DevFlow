<?php

namespace Tests\Feature\Organizations;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    public function test_an_admin_can_invite_a_new_member_by_email(): void
    {
        $organization = Organization::factory()->create();
        $admin = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Admin)->create();

        $response = $this->actingAs($admin->user)->postJson("/api/v1/organizations/{$organization->id}/invitations", [
            'email' => 'newperson@example.com',
            'role' => 'developer',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('organization_invitations', [
            'organization_id' => $organization->id,
            'email' => 'newperson@example.com',
            'role' => 'developer',
        ]);
    }

    public function test_a_developer_cannot_invite_members(): void
    {
        $organization = Organization::factory()->create();
        $developer = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();

        $response = $this->actingAs($developer->user)->postJson("/api/v1/organizations/{$organization->id}/invitations", [
            'email' => 'newperson@example.com',
            'role' => 'developer',
        ]);

        $response->assertStatus(403);
    }

    public function test_an_invitation_cannot_grant_the_owner_role(): void
    {
        $organization = Organization::factory()->create();
        $admin = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Admin)->create();

        $response = $this->actingAs($admin->user)->postJson("/api/v1/organizations/{$organization->id}/invitations", [
            'email' => 'newperson@example.com',
            'role' => 'owner',
        ]);

        $response->assertStatus(422);
    }

    public function test_accepting_a_valid_invitation_creates_membership(): void
    {
        $organization = Organization::factory()->create();
        $invitee = User::factory()->create(['email' => 'invitee@example.com']);

        $invitation = OrganizationInvitation::factory()->for($organization)->create([
            'email' => 'invitee@example.com',
            'role' => OrganizationRole::Developer,
            'token' => 'test-token-123',
            'expires_at' => now()->addDay(),
        ]);

        $response = $this->actingAs($invitee)->postJson("/api/v1/invitations/{$invitation->token}/accept");

        $response->assertCreated();
        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $invitee->id,
            'role' => 'developer',
        ]);
        $this->assertNotNull($invitation->refresh()->accepted_at);
    }

    public function test_accepting_an_expired_invitation_fails(): void
    {
        $organization = Organization::factory()->create();
        $invitee = User::factory()->create(['email' => 'invitee@example.com']);

        $invitation = OrganizationInvitation::factory()->for($organization)->create([
            'email' => 'invitee@example.com',
            'token' => 'expired-token',
            'expires_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($invitee)->postJson("/api/v1/invitations/{$invitation->token}/accept");

        $response->assertStatus(422);
        $this->assertDatabaseMissing('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $invitee->id,
        ]);
    }

    public function test_accepting_an_invitation_issued_to_a_different_email_fails(): void
    {
        $organization = Organization::factory()->create();
        $invitee = User::factory()->create(['email' => 'someone-else@example.com']);

        $invitation = OrganizationInvitation::factory()->for($organization)->create([
            'email' => 'intended-recipient@example.com',
            'token' => 'mismatched-token',
            'expires_at' => now()->addDay(),
        ]);

        $response = $this->actingAs($invitee)->postJson("/api/v1/invitations/{$invitation->token}/accept");

        $response->assertStatus(422);
    }
}
