<?php

namespace App\Modules\Sprints\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddSprintIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('sprint'));
    }

    public function rules(): array
    {
        $sprint = $this->route('sprint');

        return [
            'issue_id' => [
                'required', 'integer',
                Rule::exists('issues', 'id')->where('project_id', $sprint->project_id),
            ],
        ];
    }
}
