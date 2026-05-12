<?php

namespace App\Http\Resources\Api\V1\Content;

use App\Http\Resources\Api\V1\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkflowStateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'topic_id' => $this->topic_id,
            'from_status' => $this->from_status,
            'to_status' => $this->to_status,
            'status' => $this->to_status,
            'workflow_status' => $this->to_status,
            'reason' => $this->reason,
            'changed_by_user_id' => $this->changed_by_user_id,
            'changed_by' => $this->whenLoaded('changedBy', fn () => new UserResource($this->changedBy)),
            'changed_at' => optional($this->changed_at)->toISOString(),
            'created_at' => optional($this->created_at)->toISOString(),
        ];
    }
}
