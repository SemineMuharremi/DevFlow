<?php

namespace Tests\Feature\Ai;

use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    public function test_the_app_functions_with_no_ai_provider_configured(): void
    {
        // Default config/ai.php has AI_PROVIDER unset, i.e. the NullAiProvider is bound (NFR-3).
        $organization = Organization::factory()->create();
        $member = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $issue = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);

        $response = $this->actingAs($member->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/ai/issues/{$issue->id}/generate-description");

        // Never a 500 — a clean, typed "unavailable" response (docs/08-ai-architecture.md §5).
        $response->assertStatus(503);
        $response->assertJsonPath('code', 'ai_unavailable');

        $this->assertDatabaseHas('ai_requests', ['feature' => 'generate_description', 'status' => 'failed']);
    }

    public function test_an_outsider_cannot_request_an_ai_suggestion_for_an_issue_they_cannot_view(): void
    {
        $organization = Organization::factory()->create();
        $outsiderDeveloper = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create(['is_restricted' => true]);
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $issue = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);

        $response = $this->actingAs($outsiderDeveloper->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/ai/issues/{$issue->id}/breakdown-subtasks");

        $response->assertStatus(403);
    }

    public function test_repeated_failures_open_the_circuit_breaker(): void
    {
        $organization = Organization::factory()->create();
        $member = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $issue = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);

        config(['ai.circuit_breaker.failure_threshold' => 2]);

        for ($i = 0; $i < 2; $i++) {
            $this->actingAs($member->user)
                ->withHeader('X-Organization-Id', $organization->id)
                ->postJson("/api/v1/ai/issues/{$issue->id}/generate-description")
                ->assertStatus(503);
        }

        // The breaker is now open — this logs as 'failed' without the provider even being reconsulted,
        // but either way the response contract is identical (ai_unavailable, never 500).
        $this->actingAs($member->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/ai/issues/{$issue->id}/generate-description")
            ->assertStatus(503)
            ->assertJsonPath('code', 'ai_unavailable');

        $this->assertDatabaseHas('ai_requests', ['error' => 'Circuit breaker open.']);
    }

    public function test_ai_requests_log_is_visible_to_admins_only(): void
    {
        $organization = Organization::factory()->create();
        $admin = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Admin)->create();
        $developer = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        \App\Modules\Ai\Models\AiRequest::factory()->create(['organization_id' => $organization->id]);

        $this->actingAs($developer->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson('/api/v1/ai/requests')
            ->assertStatus(403);

        $this->actingAs($admin->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->getJson('/api/v1/ai/requests')
            ->assertOk();
    }

    public function test_ai_requests_log_never_leaks_another_organizations_rows(): void
    {
        $orgA = Organization::factory()->create();
        \App\Modules\Ai\Models\AiRequest::factory()->create(['organization_id' => $orgA->id]);

        $orgB = Organization::factory()->create();
        $adminOfOrgB = OrganizationMember::factory()->for($orgB)->role(OrganizationRole::Admin)->create();

        $response = $this->actingAs($adminOfOrgB->user)
            ->withHeader('X-Organization-Id', $orgB->id)
            ->getJson('/api/v1/ai/requests');

        $response->assertOk();
        $this->assertCount(0, $response->json('data'));
    }
}
