<?php

namespace App\Modules\Projects\Http\Requests;

use App\Modules\Organizations\Models\OrganizationMember;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddProjectMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageMembers', $this->route('project'));
    }

    public function rules(): array
    {
        $organizationId = $this->route('project')->organization_id;

        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists(OrganizationMember::class, 'user_id')->where('organization_id', $organizationId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.exists' => 'The user must already be a member of this organization.',
        ];
    }
}
