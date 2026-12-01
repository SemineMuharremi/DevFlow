<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organizations\Http\Requests\UpdateSettingsRequest;
use App\Modules\Organizations\Models\Organization;

class OrganizationSettingController extends Controller
{
    public function show(Organization $organization)
    {
        $this->authorize('view', $organization);

        return response()->json(['data' => $organization->settings?->settings ?? []]);
    }

    public function update(UpdateSettingsRequest $request, Organization $organization)
    {
        $setting = $organization->settings()->firstOrCreate([]);
        $setting->update(['settings' => $request->validated()['settings']]);

        return response()->json(['data' => $setting->settings]);
    }
}
