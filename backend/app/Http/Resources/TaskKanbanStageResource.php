<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskKanbanStageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            'is_initial' => $this->is_initial,
            'is_final' => $this->is_final,
            'final_status' => $this->finalStatus?->only(['id', 'slug', 'name']),
            'tasks' => TaskResource::collection($this->whenLoaded('tasks'))->resolve($request),
        ];
    }
}
