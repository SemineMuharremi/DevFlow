<?php

namespace App\Modules\Issues\Http\Requests;

use App\Modules\Issues\Models\Label;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLabelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', [Label::class, $this->route('organization')]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes', 'string', 'max:50',
                Rule::unique('labels', 'name')
                    ->where('organization_id', $this->route('organization')->id)
                    ->ignore($this->route('label')),
            ],
            'color' => ['sometimes', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }
}
