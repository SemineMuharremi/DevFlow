<?php

namespace App\Modules\Issues\Http\Requests;

use App\Modules\Issues\IssueType;
use App\Modules\Issues\Models\Issue;
use App\Modules\Projects\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class CreateIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('createInProject', [Issue::class, $this->route('project')]);
    }

    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');
        $organizationId = $project->organization_id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', new Enum(IssueType::class)],
            'status_id' => [
                'required', 'integer',
                Rule::exists('issue_statuses', 'id')->where('organization_id', $organizationId),
            ],
            'priority_id' => [
                'nullable', 'integer',
                Rule::exists('issue_priorities', 'id')->where('organization_id', $organizationId),
            ],
            'assignee_id' => [
                'nullable', 'integer',
                Rule::exists('organization_members', 'user_id')->where('organization_id', $organizationId),
            ],
            'parent_issue_id' => [
                'nullable', 'integer',
                Rule::exists('issues', 'id')->where('project_id', $project->id),
            ],
            'due_date' => ['nullable', 'date'],
            'estimate_points' => ['nullable', 'integer', 'min:0'],
            'label_ids' => ['nullable', 'array'],
            'label_ids.*' => [
                'integer',
                Rule::exists('labels', 'id')->where('organization_id', $organizationId),
            ],
        ];
    }
}
