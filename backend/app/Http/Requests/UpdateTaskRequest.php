<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'sprint_id' => ['sometimes', 'required', 'integer', 'exists:sprints,id'],
            'project_id' => ['prohibited'],
            'process_stage_id' => ['prohibited'],
            'iteration_number' => ['prohibited'],
            'current_workflow_stage_id' => ['prohibited'],
            'task_workflow_stage_id' => ['prohibited'],
            'status_id' => ['prohibited'],
            'opened_at' => ['prohibited'],
            'due_date' => ['prohibited'],
            'started_at' => ['prohibited'],
            'completed_at' => ['prohibited'],
            'responsible_user_id' => ['prohibited'],
            'collaborator_user_ids' => ['prohibited'],
        ];
    }
}
