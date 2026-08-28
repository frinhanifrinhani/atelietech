<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeProjectStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('status')) {
            $this->merge(['status' => strtoupper((string) $this->input('status'))]);
        }
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(['ATIVO', 'INATIVO'])],
        ];
    }
}
