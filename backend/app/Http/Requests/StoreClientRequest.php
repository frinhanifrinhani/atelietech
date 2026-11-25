<?php

namespace App\Http\Requests;

use App\Rules\ValidFiscalDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('document_type')) {
            $this->merge(['document_type' => strtoupper((string) $this->input('document_type'))]);
        }

        if ($this->has('document_number')) {
            $this->merge(['document_number' => preg_replace('/\D+/', '', (string) $this->input('document_number'))]);
        }
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:200'],
            'document_type' => ['required', 'string', Rule::in(['CPF', 'CNPJ'])],
            'document_number' => [
                'required',
                'string',
                new ValidFiscalDocument($this->input('document_type')),
                Rule::unique('clients', 'document_number')->where(
                    fn ($query) => $query->where('document_type', $this->input('document_type'))
                ),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'postal_code' => ['nullable', 'string', 'regex:/^[0-9]{8}$/'],
            'street' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:150'],
            'state' => ['nullable', 'string', 'size:2'],
            'email' => ['required', 'email', 'max:255'],
            'business_area' => ['nullable', 'string', 'max:150'],
            'initial_project_summary' => ['nullable', 'string'],
            'status_id' => ['prohibited'],
            'registered_at' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'document_number.unique' => 'Este documento ja esta cadastrado.',
        ];
    }
}
