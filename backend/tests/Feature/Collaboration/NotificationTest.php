<?php

namespace Tests\Feature\Collaboration;

use App\Modules\Collaboration\Models\Notification;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    public function test_assigning_an_issue_notifies_the_new_assignee(): void
    {
        $organization = Organization::factory()->create();
        $pm = OrganizationMember::factory()->for($organization)->role(OrganizationRole::ProjectManager)->create();
        $assignee = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);

        $created = $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/projects/{$project->id}/issues", [
                'title' => 'Issue', 'type' => 'task', 'status_id' => $status->id,
            ]);

        $this->actingAs($pm->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->patchJson("/api/v1/projects/{$project->id}/issues/{$created->json('data.id')}", [
                'assignee_id' => $assignee->user_id,
            ])->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $assignee->user_id, 'type' => 'issue.assigned',
        ]);
    }

    public function test_a_user_can_list_and_mark_their_own_notifications_read(): void
    {
        $user = \App\Models\User::factory()->create();
        $notification = Notification::factory()->create(['user_id' => $user->id]);

        $list = $this->actingAs($user)->getJson('/api/v1/notifications');
        $list->assertOk();
        $this->assertCount(1, $list->json('data'));

        $markRead = $this->actingAs($user)->postJson("/api/v1/notifications/{$notification->id}/read");
        $markRead->assertOk();
        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_a_user_cannot_mark_another_users_notification_as_read(): void
    {
        $owner = \App\Models\User::factory()->create();
        $intruder = \App\Models\User::factory()->create();
        $notification = Notification::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($intruder)->postJson("/api/v1/notifications/{$notification->id}/read");

        $response->assertStatus(403);
        $this->assertNull($notification->refresh()->read_at);
    }

    public function test_mark_all_read_only_affects_the_current_users_notifications(): void
    {
        $user = \App\Models\User::factory()->create();
        $other = \App\Models\User::factory()->create();
        $mine = Notification::factory()->create(['user_id' => $user->id]);
        $theirs = Notification::factory()->create(['user_id' => $other->id]);

        $this->actingAs($user)->postJson('/api/v1/notifications/read-all')->assertOk();

        $this->assertNotNull($mine->refresh()->read_at);
        $this->assertNull($theirs->refresh()->read_at);
    }
}
