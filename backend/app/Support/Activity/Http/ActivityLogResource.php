<?php

namespace App\Support\Activity\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            'action' => $this->action,
            'actor_id' => $this->actor_id,
            'changes' => $this->changes,
            'created_at' => $this->created_at,
        ];
    }
}
