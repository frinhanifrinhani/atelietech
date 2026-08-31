<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderProcessStagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stages' => ['required', 'array', 'min:1'],
            'stages.*' => ['required', 'integer', 'distinct', 'exists:process_stages,id'],
        ];
    }
}
