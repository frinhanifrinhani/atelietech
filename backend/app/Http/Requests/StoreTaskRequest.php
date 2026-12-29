<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'sprint_id' => ['required', 'integer', 'exists:sprints,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'responsible_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'collaborator_user_ids' => ['sometimes', 'array'],
            'collaborator_user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'process_stage_id' => ['prohibited'],
            'iteration_number' => ['prohibited'],
            'current_workflow_stage_id' => ['prohibited'],
            'task_workflow_stage_id' => ['prohibited'],
            'status_id' => ['prohibited'],
            'opened_at' => ['prohibited'],
            'due_date' => ['prohibited'],
            'started_at' => ['prohibited'],
            'completed_at' => ['prohibited'],
            'created_by_user_id' => ['prohibited'],
        ];
    }
}
