<?php

namespace App\Modules\Organizations\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganizationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // When this organization came from the user's belongsToMany('organizations')
        // relation (e.g. the index listing), the role is already on the pivot —
        // free, no extra query. Falls back to a single lookup for the
        // single-resource responses (show/update), where no pivot is loaded.
        // Avoids an N+1 (one roleIn() query per organization) on the list endpoint.
        $myRole = $this->pivot?->role ?? $request->user()?->roleIn($this->id);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'owner_id' => $this->owner_id,
            'my_role' => $myRole,
            'created_at' => $this->created_at,
        ];
    }
}
