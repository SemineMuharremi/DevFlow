<?php

namespace App\Modules\Projects\Http\Requests;

use App\Modules\Projects\Models\Project;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tenant = app(TenantContext::class);

        return $tenant->hasContext()
            && $this->user()->can('createInOrganization', [Project::class, $tenant->organizationId()]);
    }

    public function rules(): array
    {
        $organizationId = app(TenantContext::class)->organizationId();

        return [
            'name' => ['required', 'string', 'max:255'],
            'key' => [
                'required', 'string', 'max:10', 'alpha_dash', 'uppercase',
                Rule::unique('projects', 'key')
                    ->where('organization_id', $organizationId)
                    ->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string'],
            'is_restricted' => ['boolean'],
        ];
    }
}
