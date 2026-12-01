<?php

namespace App\Modules\Organizations\Http\Requests;

use App\Modules\Organizations\OrganizationRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateMemberRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageMembers', $this->route('organization'));
    }

    public function rules(): array
    {
        return [
            'role' => ['required', new Enum(OrganizationRole::class)],
        ];
    }
}
