<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskWorkflowStageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'is_initial' => $this->is_initial,
            'is_final' => $this->is_final,
            'final_status' => $this->whenLoaded('finalStatus', fn (): ?array => $this->finalStatus ? [
                'id' => $this->finalStatus->id,
                'entity_type' => $this->finalStatus->entity_type,
                'slug' => $this->finalStatus->slug,
                'name' => $this->finalStatus->name,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
