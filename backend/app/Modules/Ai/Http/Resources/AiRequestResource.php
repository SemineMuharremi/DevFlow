<?php

namespace App\Modules\Ai\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AiRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'feature' => $this->feature,
            'provider' => $this->provider,
            'status' => $this->status,
            'output' => $this->output,
            'error' => $this->error,
            'latency_ms' => $this->latency_ms,
            'created_at' => $this->created_at,
        ];
    }
}
