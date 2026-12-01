<?php

namespace Tests\Feature\Collaboration;

use App\Modules\Collaboration\Jobs\SendNotificationJob;
use App\Modules\Issues\Models\Issue;
use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Projects\Models\Project;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationJobTest extends TestCase
{
    public function test_mentioning_a_member_dispatches_a_queued_notification_job_rather_than_writing_inline(): void
    {
        Queue::fake();

        $organization = Organization::factory()->create();
        $author = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $mentioned = OrganizationMember::factory()->for($organization)->role(OrganizationRole::Developer)->create();
        $project = Project::factory()->for($organization)->create();
        $status = IssueStatus::factory()->create(['organization_id' => $organization->id]);
        $issue = Issue::factory()->create(['organization_id' => $organization->id, 'project_id' => $project->id, 'status_id' => $status->id]);

        $this->actingAs($author->user)
            ->withHeader('X-Organization-Id', $organization->id)
            ->postJson("/api/v1/issues/{$issue->id}/comments", [
                'body' => 'cc @mentioned', 'mentioned_user_ids' => [$mentioned->user_id],
            ])->assertCreated();

        Queue::assertPushed(SendNotificationJob::class, fn ($job) => $job->recipientUserId === $mentioned->user_id
            && $job->type === 'comment.mentioned');
    }

    public function test_the_job_itself_writes_the_notification_row_when_executed(): void
    {
        $organization = Organization::factory()->create();
        $recipient = \App\Models\User::factory()->create();

        $job = new SendNotificationJob($recipient->id, $organization->id, 'comment.mentioned', ['issue_id' => 1]);
        $job->handle(app(\App\Modules\Collaboration\Services\NotificationService::class));

        $this->assertDatabaseHas('notifications', ['user_id' => $recipient->id, 'type' => 'comment.mentioned']);
    }
}
