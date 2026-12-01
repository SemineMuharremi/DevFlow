<?php

namespace Tests\Feature\Collaboration;

use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use Tests\TestCase;

class CommentTest extends TestCase
{
    private function makeIssue(Organization $organization, Project $project): Issue
    {
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);

        return Issue::factory()->create([
            'organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id,
        ]);
    }

    public function test_a_project_member_can_comment_on_an_issue(): void
    {
        $organization = Organization::factory()->create();
        $viewer = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Viewer)->create();
        $project = Project::factory()->for($organization)->create();
        $issue = $this->makeIssue($organization, $project);

        $response = $this->actingAs($viewer->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/issues/{$issue->id}/comments", ['body' => 'Looks good to me.']);

        $response->assertCreated();
        $this->assertDatabaseHas('comments', ['commentable_id' => $issue->id, 'author_id' => $viewer->user_id]);
    }

    public function test_an_outsider_cannot_comment_on_a_restricted_projects_issue(): void
    {
        $organization = Organization::factory()->create();
        $outsider = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create(['is_restricted' => true]);
        $issue = $this->makeIssue($organization, $project);

        $response = $this->actingAs($outsider->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/issues/{$issue->id}/comments", ['body' => 'Should fail.']);

        $response->assertStatus(403);
    }

    public function test_only_the_author_can_edit_their_comment(): void
    {
        $organization = Organization::factory()->create();
        $author = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $other = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create();
        $issue = $this->makeIssue($organization, $project);

        $created = $this->actingAs($author->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/issues/{$issue->id}/comments", ['body' => 'Original']);
        $commentId = $created->json('data.id');

        $this->actingAs($other->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->patchJson("/api/v1/comments/{$commentId}", ['body' => 'Hijacked'])
            ->assertStatus(403);

        $this->actingAs($author->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->patchJson("/api/v1/comments/{$commentId}", ['body' => 'Edited'])
            ->assertOk()
            ->assertJsonPath('data.body', 'Edited');
    }

    public function test_an_org_admin_can_delete_someone_elses_comment_but_a_developer_cannot(): void
    {
        $organization = Organization::factory()->create();
        $author = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $otherDeveloper = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $admin = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Admin)->create();
        $project = Project::factory()->for($organization)->create();
        $issue = $this->makeIssue($organization, $project);

        $created = $this->actingAs($author->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/issues/{$issue->id}/comments", ['body' => 'Original']);
        $commentId = $created->json('data.id');

        $this->actingAs($otherDeveloper->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->deleteJson("/api/v1/comments/{$commentId}")
            ->assertStatus(403);

        $this->actingAs($admin->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->deleteJson("/api/v1/comments/{$commentId}")
            ->assertOk();

        $this->assertSoftDeleted('comments', ['id' => $commentId]);
    }

    public function test_mentioning_a_member_creates_a_notification_for_them(): void
    {
        $organization = Organization::factory()->create();
        $author = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $mentioned = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create();
        $issue = $this->makeIssue($organization, $project);

        $response = $this->actingAs($author->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/issues/{$issue->id}/comments", [
                'body' => 'Hey @mentioned, check this out.',
                'mentioned_user_ids' => [$mentioned->user_id],
            ]);

        $response->assertCreated();
        $this->assertDatabaseHas('mentions', ['mentioned_user_id' => $mentioned->user_id]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $mentioned->user_id, 'type' => 'comment.mentioned',
        ]);
    }

    public function test_replies_are_limited_to_one_level(): void
    {
        $organization = Organization::factory()->create();
        $author = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create();
        $issue = $this->makeIssue($organization, $project);

        $root = $this->actingAs($author->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/issues/{$issue->id}/comments", ['body' => 'Root comment']);

        $reply = $this->actingAs($author->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/issues/{$issue->id}/comments", [
                'body' => 'A reply', 'parent_comment_id' => $root->json('data.id'),
            ]);
        $reply->assertCreated();

        // Replying to a reply is rejected (only one level deep).
        $nestedReply = $this->actingAs($author->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/issues/{$issue->id}/comments", [
                'body' => 'A reply to a reply', 'parent_comment_id' => $reply->json('data.id'),
            ]);
        $nestedReply->assertStatus(422);
    }
}
