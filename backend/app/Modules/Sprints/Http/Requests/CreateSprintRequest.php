<?php

namespace App\Modules\Sprints\Http\Requests;

use App\Modules\Sprints\Models\Sprint;
use Illuminate\Foundation\Http\FormRequest;

class CreateSprintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('createInProject', [Sprint::class, $this->route('project')]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'goal' => ['nullable', 'string'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ];
    }
}
