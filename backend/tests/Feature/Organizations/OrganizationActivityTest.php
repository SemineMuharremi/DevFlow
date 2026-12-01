<?php

namespace Tests\Feature\Organizations;

use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use App\Support\Activity\ActivityLog;
use Tests\TestCase;

class OrganizationActivityTest extends TestCase
{
    public function test_a_member_can_view_the_organizations_activity_feed(): void
    {
        $organization = Organization::factory()->create();
        $member = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $issue = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);

        ActivityLog::create([
            'organization_id' => $organization->id,
            'subject_type' => $issue->getMorphClass(),
            'subject_id' => $issue->id,
            'actor_id' => $member->user_id,
            'action' => 'created',
            'changes' => ['after' => ['title' => $issue->title]],
        ]);

        $response = $this->actingAs($member->user)->getJson("/api/v1/organizations/{$organization->id}/activity");

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $response->assertJsonPath('data.0.action', 'created');
    }

    public function test_a_non_member_cannot_view_the_activity_feed(): void
    {
        $organization = Organization::factory()->create();
        $outsider = \App\Models\User::factory()->create();

        $response = $this->actingAs($outsider)->getJson("/api/v1/organizations/{$organization->id}/activity");

        $response->assertStatus(403);
    }

    public function test_the_activity_feed_never_leaks_another_organizations_entries(): void
    {
        $orgA = Organization::factory()->create();
        $projectA = Project::factory()->for($orgA)->create();
        $statusA = IssueStatus::factory()->create(['organization_id' => $orgA->id]);
        $issueA = Issue::factory()->create(['organization_id' => $orgA->id, 'project_id' => $projectA->id, 'status_id' => $statusA->id]);
        ActivityLog::create([
            'organization_id' => $orgA->id, 'subject_type' => $issueA->getMorphClass(), 'subject_id' => $issueA->id,
            'actor_id' => null, 'action' => 'created', 'changes' => [],
        ]);

        $orgB = Organization::factory()->create();
        $memberOfOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Owner)->create();

        $response = $this->actingAs($memberOfOrgB->user)->getJson("/api/v1/organizations/{$orgB->id}/activity");

        $response->assertOk();
        $this->assertCount(0, $response->json('data'));
    }
}
