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
            'cancellation_notes' => ['required', 'string', 'max:2000', function ($attribute, $value, $fail): void {
                if (trim((string) $value) === '') $fail('Informe uma justificativa para o cancelamento.');
            }],
        ];
    }
}
