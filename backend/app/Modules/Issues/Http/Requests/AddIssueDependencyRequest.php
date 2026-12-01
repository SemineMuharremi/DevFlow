<?php

namespace App\Modules\Issues\Http\Requests;

use App\Modules\Issues\DependencyType;
use App\Modules\Issues\Models\Issue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class AddIssueDependencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageDependencies', $this->route('issue'));
    }

    public function rules(): array
    {
        /** @var Issue $issue */
        $issue = $this->route('issue');

        return [
            'depends_on_issue_id' => [
                'required', 'integer',
                Rule::exists('issues', 'id')->where('project_id', $issue->project_id),
            ],
            'type' => ['required', new Enum(DependencyType::class)],
        ];
    }
}
