<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing(['project.client', 'sprint', 'processStage', 'workflowStage.finalStatus', 'status', 'responsible', 'createdBy', 'collaborators']);

        return [
            'id' => $this->id,
            'task_code' => $this->task_code,
            'title' => $this->title,
            'description' => $this->description,
            'sprint' => $this->sprint ? ['id' => $this->sprint->id, 'number' => $this->sprint->number, 'name' => 'Sprint-'.$this->sprint->number, 'status' => $this->sprint->status] : null,
            'iteration_number' => $this->iteration_number,
            'project' => $this->project ? [
                'id' => $this->project->id,
                'name' => $this->project->name,
                'iteration_number' => $this->project->iteration_number,
                'client' => $this->project->client ? [
                    'id' => $this->project->client->id,
                    'company_name' => $this->project->client->company_name,
                ] : null,
            ] : null,
            'process_stage' => $this->processStage ? [
                'id' => $this->processStage->id,
                'name' => $this->processStage->name,
                'sort_order' => $this->processStage->sort_order,
            ] : null,
            'workflow_stage' => $this->workflowStage ? [
                'id' => $this->workflowStage->id,
                'name' => $this->workflowStage->name,
                'sort_order' => $this->workflowStage->sort_order,
                'is_initial' => $this->workflowStage->is_initial,
                'is_final' => $this->workflowStage->is_final,
                'final_status' => $this->workflowStage->finalStatus ? [
                    'id' => $this->workflowStage->finalStatus->id,
                    'entity_type' => $this->workflowStage->finalStatus->entity_type,
                    'slug' => $this->workflowStage->finalStatus->slug,
                    'name' => $this->workflowStage->finalStatus->name,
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
            'subtasks_summary' => [
                'total' => (int) ($this->subtasks_count ?? 0),
                'completed' => (int) ($this->completed_subtasks_count ?? 0),
                'pending' => (int) ($this->pending_subtasks_count ?? 0),
                'cancelled' => (int) ($this->cancelled_subtasks_count ?? 0),
            ],
            'created_by' => $this->createdBy ? [
                'id' => $this->createdBy->id,
                'name' => $this->createdBy->name,
            ] : null,
            'opened_at' => $this->opened_at,
            'due_date' => $this->due_date,
            'started_at' => $this->started_at,
            'completed_at' => $this->completed_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}



