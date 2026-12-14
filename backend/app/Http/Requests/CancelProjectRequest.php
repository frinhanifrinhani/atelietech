<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cancellation_notes' => ['nullable', 'string'],
        ];
    }
}