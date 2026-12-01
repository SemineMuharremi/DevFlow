<?php

namespace App\Modules\Issues\Http\Requests;

use App\Modules\Issues\Models\IssuePriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateIssuePriorityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', [IssuePriority::class, $this->route('organization')]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('issue_priorities', 'name')->where('organization_id', $this->route('organization')->id),
            ],
            'level' => ['required', 'integer'],
        ];
    }
}
