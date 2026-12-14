<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubtaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing(['task.project', 'status', 'responsible', 'createdBy', 'collaborators']);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'task' => $this->task ? [
                'id' => $this->task->id,
                'task_code' => $this->task->task_code,
                'title' => $this->task->title,
                'project' => $this->task->project ? [
                    'id' => $this->task->project->id,
                    'name' => $this->task->project->name,
                ] : null,
            ] : null,
            'status' => $this->status ? [
                'id' => $this->status->id,
                'entity_type' => $this->status->entity_type,
                'slug' => $this->status->slug,
                'name' => $this->status->name,
            ] : null,
            'responsible' => $this->responsible ? [
                'id' => $this->responsible->id,
                'name' => $this->responsible->name,
                'email' => $this->responsible->email,
                'is_active' => $this->responsible->is_active,
            ] : null,
            'collaborators' => $this->collaborators->map(fn ($user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
            ])->values()->all(),
            'created_by' => $this->createdBy ? [
                'id' => $this->createdBy->id,
                'name' => $this->createdBy->name,
            ] : null,
            'completed_at' => $this->completed_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
