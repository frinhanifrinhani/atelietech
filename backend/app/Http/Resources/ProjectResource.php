<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing(['client', 'status', 'currentProcessStage']);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'iteration_number' => $this->iteration_number,
            'current_process_stage' => $this->whenLoaded('currentProcessStage', fn () => $this->currentProcessStage ? [
                'id' => $this->currentProcessStage->id,
                'name' => $this->currentProcessStage->name,
                'sort_order' => $this->currentProcessStage->sort_order,
                'require_completed_tasks' => $this->currentProcessStage->require_completed_tasks,
            ] : null),
            'status' => new StatusResource($this->whenLoaded('status')),
            'client' => $this->whenLoaded('client', fn () => [
                'id' => $this->client->id,
                'company_name' => $this->client->company_name,
            ]),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}