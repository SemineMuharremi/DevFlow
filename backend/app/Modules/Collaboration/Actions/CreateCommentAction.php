<?php

namespace App\Modules\Collaboration\Actions;

use App\Models\User;
use App\Modules\Collaboration\Jobs\SendNotificationJob;
use App\Modules\Collaboration\Models\Comment;
use App\Modules\Collaboration\Models\Mention;
use App\Modules\Issues\Models\Issue;
use App\Modules\Organizations\Models\OrganizationMember;
use Illuminate\Support\Facades\DB;

class CreateCommentAction
{
    public function execute(Issue $issue, User $author, array $data): Comment
    {
        return DB::transaction(function () use ($issue, $author, $data) {
            $comment = Comment::create([
                'organization_id' => $issue->organization_id,
                'commentable_type' => 'issue',
                'commentable_id' => $issue->id,
                'parent_comment_id' => $data['parent_comment_id'] ?? null,
                'author_id' => $author->id,
                'body' => $data['body'],
            ]);

            $mentionedUserIds = array_unique($data['mentioned_user_ids'] ?? []);

            foreach ($mentionedUserIds as $userId) {
                if ((int) $userId === $author->id) {
                    continue;
                }

                Mention::create(['comment_id' => $comment->id, 'mentioned_user_id' => $userId]);

                $member = OrganizationMember::where('organization_id', $issue->organization_id)
                    ->where('user_id', $userId)
                    ->first();

                if ($member) {
                    SendNotificationJob::dispatch($userId, $issue->organization_id, 'comment.mentioned', [
                        'issue_id' => $issue->id,
                        'comment_id' => $comment->id,
                        'author_id' => $author->id,
                    ]);
                }
            }

            if ($issue->assignee_id && $issue->assignee_id !== $author->id && ! in_array($issue->assignee_id, $mentionedUserIds, true)) {
                SendNotificationJob::dispatch($issue->assignee_id, $issue->organization_id, 'comment.added', [
                    'issue_id' => $issue->id,
                    'comment_id' => $comment->id,
                    'author_id' => $author->id,
                ]);
            }

            return $comment;
        });
    }
}
