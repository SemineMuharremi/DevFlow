<?php

namespace App\Modules\Collaboration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Collaboration\Actions\CreateCommentAction;
use App\Modules\Collaboration\Http\Requests\CreateCommentRequest;
use App\Modules\Collaboration\Http\Requests\UpdateCommentRequest;
use App\Modules\Collaboration\Http\Resources\CommentResource;
use App\Modules\Collaboration\Models\Comment;
use App\Modules\Issues\Models\Issue;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request, Issue $issue)
    {
        $this->authorize('view', $issue);

        $comments = Comment::where('commentable_type', 'issue')
            ->where('commentable_id', $issue->id)
            ->orderBy('created_at')
            ->paginate(min((int) $request->integer('per_page', 25), 100));

        return CommentResource::collection($comments);
    }

    public function store(CreateCommentRequest $request, Issue $issue, CreateCommentAction $action)
    {
        $comment = $action->execute($issue, $request->user(), $request->validated());

        return response()->json(['data' => new CommentResource($comment)], 201);
    }

    public function update(UpdateCommentRequest $request, Comment $comment)
    {
        $comment->update($request->validated());

        return new CommentResource($comment);
    }

    public function destroy(Request $request, Comment $comment)
    {
        $this->authorize('delete', $comment);

        $comment->delete();

        return response()->json(['message' => 'Comment deleted.']);
    }
}
