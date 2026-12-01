<?php

namespace Tests\Feature\Organizations;

use App\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    public function test_a_verified_user_can_create_an_organization_and_becomes_owner(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/organizations', [
            'name' => 'Acme Inc',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.name', 'Acme Inc');

        $this->assertDatabaseHas('organizations', ['name' => 'Acme Inc', 'owner_id' => $user->id]);
        $this->assertDatabaseHas('organization_members', [
            'user_id' => $user->id,
            'role' => OrganizationRole::Owner->value,
        ]);
        // Default settings row created alongside the organization (FR-30).
        $organization = Organization::where('name', 'Acme Inc')->first();
        $this->assertDatabaseHas('organization_settings', ['organization_id' => $organization->id]);
    }

    public function test_an_unverified_user_cannot_create_an_organization(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/organizations', ['name' => 'Acme Inc']);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('organizations', ['name' => 'Acme Inc']);
    }

    public function test_a_member_can_view_their_organization(): void
    {
        $organization = Organization::factory()->create();
        $member = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();

        $response = $this->actingAs($member->user)->getJson("/api/v1/organizations/{$organization->id}");

        $response->assertOk();
        $response->assertJsonPath('data.id', $organization->id);
    }

    public function test_a_non_member_cannot_view_the_organization(): void
    {
        $organization = Organization::factory()->create();
        $outsider = User::factory()->create();

        $response = $this->actingAs($outsider)->getJson("/api/v1/organizations/{$organization->id}");

        $response->assertStatus(403);
    }

    public function test_a_developer_cannot_update_organization_settings_but_an_admin_can(): void
    {
        $organization = Organization::factory()->create();
        $developer = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $admin = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Admin)->create();

        $this->actingAs($developer->user)
            ->patchJson("/api/v1/organizations/{$organization->id}", ['name' => 'New Name'])
            ->assertStatus(403);

        $this->actingAs($admin->user)
            ->patchJson("/api/v1/organizations/{$organization->id}", ['name' => 'New Name'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name');
    }

    public function test_listing_organizations_does_not_run_an_extra_query_per_organization(): void
    {
        // Regression test: OrganizationResource used to call User::roleIn(),
        // which re-queries organization_members per row — an N+1 that scaled
        // with how many organizations the user belongs to. It now reads the
        // role off the already-loaded pivot instead, so serializing N
        // organizations (already fetched via the pivot relation) costs zero
        // additional queries, regardless of N.
        $user = User::factory()->create();

        foreach (range(1, 5) as $i) {
            $organization = Organization::factory()->create();
            OrganizationMember::factory()->for($organization)->for($user)->role(OrganizationRole::Developer)->create();
        }

        $organizations = $user->organizations()->get();
        $this->assertCount(5, $organizations);

        DB::enableQueryLog();
        $serialized = \App\Modules\Organizations\Http\Resources\OrganizationResource::collection($organizations)->resolve();
        $queryCount = count(DB::getQueryLog());
        DB::flushQueryLog();

        $this->assertSame(0, $queryCount, 'Serializing organizations already fetched via the pivot should run zero extra queries.');

        foreach ($serialized as $org) {
            $this->assertSame('developer', $org['my_role']);
        }
    }
}
