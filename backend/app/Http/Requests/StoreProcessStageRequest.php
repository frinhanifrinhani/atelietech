<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProcessStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('process_stages', 'name')],
            'description' => ['nullable', 'string'],
            'require_completed_tasks' => ['sometimes', 'boolean'],
            'sort_order' => ['prohibited'],
            'is_active' => ['prohibited'],
        ];
    }
}
