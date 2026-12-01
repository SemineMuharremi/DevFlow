<?php

namespace App\Modules\Issues\Http\Requests;

use App\Modules\Issues\Models\IssueStatus;
use App\Modules\Issues\StatusCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateIssueStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', [IssueStatus::class, $this->route('organization')]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes', 'string', 'max:50',
                Rule::unique('issue_statuses', 'name')
                    ->where('organization_id', $this->route('organization')->id)
                    ->ignore($this->route('status')),
            ],
            'category' => ['sometimes', new Enum(StatusCategory::class)],
            'position' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ];
    }
}
