<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSubtaskRequest extends FormRequest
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
            'task_id' => ['prohibited'],
            'status_id' => ['prohibited'],
            'responsible_user_id' => ['prohibited'],
            'collaborator_user_ids' => ['prohibited'],
            'completed_at' => ['prohibited'],
            'created_by_user_id' => ['prohibited'],
        ];
    }
}
