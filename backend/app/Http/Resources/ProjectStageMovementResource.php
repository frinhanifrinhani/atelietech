<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectStageMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing(['fromStage', 'toStage', 'movedBy']);

        return [
            'id' => $this->id,
            'iteration_number' => $this->iteration_number,
            'from_process_stage' => $this->whenLoaded('fromStage', fn () => $this->fromStage ? [
                'id' => $this->fromStage->id,
                'name' => $this->fromStage->name,
            ] : null),
            'to_process_stage' => $this->whenLoaded('toStage', fn () => [
                'id' => $this->toStage->id,
                'name' => $this->toStage->name,
            ]),
            'moved_by' => $this->whenLoaded('movedBy', fn () => $this->movedBy ? [
                'id' => $this->movedBy->id,
                'name' => $this->movedBy->name,
            ] : null),
            'pending_tasks_count' => $this->pending_tasks_count,
            'pending_tasks_justification' => $this->pending_tasks_justification,
            'moved_at' => $this->moved_at,
            'created_at' => $this->created_at,
        ];
    }
}