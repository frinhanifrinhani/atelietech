<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MoveTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'task_workflow_stage_id' => ['required_without:current_workflow_stage_id', 'integer', 'exists:task_workflow_stages,id'],
            'current_workflow_stage_id' => ['sometimes', 'integer', 'exists:task_workflow_stages,id'],
            'confirm_pending_subtasks' => ['sometimes', 'boolean'],
        ];
    }
}
