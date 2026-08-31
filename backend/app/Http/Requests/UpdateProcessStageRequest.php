<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProcessStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $stage = $this->route('processStage');
        $stageId = $stage?->id ?? $stage;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:120', Rule::unique('process_stages', 'name')->ignore($stageId)],
            'description' => ['nullable', 'string'],
            'require_completed_tasks' => ['sometimes', 'boolean'],
            'sort_order' => ['prohibited'],
            'is_active' => ['prohibited'],
        ];
    }
}
