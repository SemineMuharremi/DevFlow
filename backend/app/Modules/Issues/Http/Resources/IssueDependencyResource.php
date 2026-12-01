<?php

namespace App\Modules\Issues\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IssueDependencyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'issue_id' => $this->issue_id,
            'depends_on_issue_id' => $this->depends_on_issue_id,
            'type' => $this->type,
            'created_at' => $this->created_at,
        ];
    }
}
