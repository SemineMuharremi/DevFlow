<?php

namespace App\Modules\Issues\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IssueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'parent_issue_id' => $this->parent_issue_id,
            'number' => $this->number,
            'code' => $this->code(),
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type,
            'status' => new IssueStatusResource($this->whenLoaded('status')),
            'priority' => new IssuePriorityResource($this->whenLoaded('priority')),
            'assignee_id' => $this->assignee_id,
            'reporter_id' => $this->reporter_id,
            'due_date' => $this->due_date?->toDateString(),
            'estimate_points' => $this->estimate_points,
            'labels' => LabelResource::collection($this->whenLoaded('labels')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
