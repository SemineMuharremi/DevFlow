<?php

namespace App\Modules\Collaboration\Policies;

use App\Models\User;
use App\Modules\Collaboration\Models\Comment;
use App\Modules\Issues\Models\Issue;
use App\Modules\Organizations\OrganizationRole;
use App\Modules\Organizations\Services\OrganizationMembershipService;

class CommentPolicy
{
    public function __construct(private OrganizationMembershipService $memberships) {}

    public function createOnIssue(User $user, Issue $issue): bool
    {
        return $user->can('view', $issue);
    }

    public function view(User $user, Comment $comment): bool
    {
        return $this->memberships->isMember($user, $comment->organization_id);
    }

    public function update(User $user, Comment $comment): bool
    {
        return $comment->author_id === $user->id;
    }

    public function delete(User $user, Comment $comment): bool
    {
        if ($comment->author_id === $user->id) {
            return true;
        }

        return $this->memberships->hasAtLeast($user, $comment->organization_id, OrganizationRole::Admin);
    }
}
