<?php

namespace App\Modules\Sprints\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SprintIssueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'issue_id' => $this->issue_id,
            'added_at' => $this->added_at,
            'removed_at' => $this->removed_at,
        ];
    }
}
