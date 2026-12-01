<?php

namespace App\Modules\Issues\Http\Requests;

use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Issues\StatusCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class CreateIssueStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', [IssueStatus::class, $this->route('organization')]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('issue_statuses', 'name')->where('organization_id', $this->route('organization')->id),
            ],
            'category' => ['required', new Enum(StatusCategory::class)],
            'position' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
