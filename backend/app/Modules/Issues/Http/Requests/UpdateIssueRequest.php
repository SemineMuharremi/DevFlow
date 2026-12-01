<?php

namespace App\Modules\Issues\Http\Requests;

use App\Modules\Issues\IssueType;
use App\Modules\Issues\Models\Issue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('issue'));
    }

    public function rules(): array
    {
        /** @var Issue $issue */
        $issue = $this->route('issue');
        $organizationId = $issue->organization_id;

        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'type' => ['sometimes', new Enum(IssueType::class)],
            'status_id' => [
                'sometimes', 'integer',
                Rule::exists('issue_statuses', 'id')->where('organization_id', $organizationId),
            ],
            'priority_id' => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('issue_priorities', 'id')->where('organization_id', $organizationId),
            ],
            'assignee_id' => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('organization_members', 'user_id')->where('organization_id', $organizationId),
            ],
            'parent_issue_id' => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('issues', 'id')->where('project_id', $issue->project_id),
                'not_in:'.$issue->id,
            ],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'estimate_points' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'label_ids' => ['sometimes', 'array'],
            'label_ids.*' => [
                'integer',
                Rule::exists('labels', 'id')->where('organization_id', $organizationId),
            ],
        ];
    }
}
