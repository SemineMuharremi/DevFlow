<?php

namespace App\Modules\Collaboration\Http\Requests;

use App\Modules\Collaboration\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('createOnIssue', [Comment::class, $this->route('issue')]);
    }

    public function rules(): array
    {
        $issue = $this->route('issue');

        return [
            'body' => ['required', 'string', 'max:10000'],
            'parent_comment_id' => [
                'nullable', 'integer',
                Rule::exists('comments', 'id')
                    ->where('commentable_type', 'issue')
                    ->where('commentable_id', $issue->id)
                    ->whereNull('parent_comment_id'), // only one level of replies
            ],
            'mentioned_user_ids' => ['nullable', 'array'],
            'mentioned_user_ids.*' => [
                'integer',
                Rule::exists('organization_members', 'user_id')->where('organization_id', $issue->organization_id),
            ],
        ];
    }
}
