<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:'.config('attachments.max_size_kb')],
            'task_id' => ['prohibited'],
            'path' => ['prohibited'],
            'disk' => ['prohibited'],
            'stored_name' => ['prohibited'],
            'mime_type' => ['prohibited'],
            'size' => ['prohibited'],
            'uploaded_by_user_id' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $file = $this->file('file');
                if (! $file || ! $file->isValid()) {
                    return;
                }

                $extension = strtolower((string) $file->getClientOriginalExtension());
                if (! in_array($extension, config('attachments.allowed_extensions', []), true)) {
                    $validator->errors()->add('file', 'O tipo de arquivo informado nao e permitido.');
                }

                $mimeType = (string) $file->getMimeType();
                if ($mimeType !== '' && ! in_array($mimeType, config('attachments.allowed_mime_types', []), true)) {
                    $validator->errors()->add('file', 'O conteudo do arquivo informado nao e permitido.');
                }
            },
        ];
    }
}
