<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubtaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'responsible_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'collaborator_user_ids' => ['sometimes', 'array'],
            'collaborator_user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'task_id' => ['prohibited'],
            'status_id' => ['prohibited'],
            'completed_at' => ['prohibited'],
            'created_by_user_id' => ['prohibited'],
        ];
    }
}
