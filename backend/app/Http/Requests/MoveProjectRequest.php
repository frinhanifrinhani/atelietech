<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MoveProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'to_process_stage_id' => ['required', 'integer', 'exists:process_stages,id'],
            'justification' => ['nullable', 'string'],
        ];
    }
}