<?php

namespace App\Modules\Issues\Http\Requests;

use App\Modules\Issues\Models\IssuePriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIssuePriorityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', [IssuePriority::class, $this->route('organization')]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes', 'string', 'max:50',
                Rule::unique('issue_priorities', 'name')
                    ->where('organization_id', $this->route('organization')->id)
                    ->ignore($this->route('priority')),
            ],
            'level' => ['sometimes', 'integer'],
        ];
    }
}
