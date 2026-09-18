<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;
use App\Repositories\AttachmentRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AttachmentService
{
    public function __construct(
        private readonly AttachmentRepository $attachments,
        private readonly AuditLogService $auditLogs,
    ) {
    }

    public function list(Task $task): Collection
    {
        return $this->attachments->listForTask($task);
    }

    public function show(Attachment $attachment): Attachment
    {
        return $attachment->load(['uploadedBy', 'task']);
    }

    public function upload(Task $task, UploadedFile $file, ?User $user): Attachment
    {
        $this->ensureTaskAcceptsUploads($task);
        $this->ensureAllowedFile($file);

        $disk = (string) config('attachments.disk', 'local');
        $extension = strtolower((string) $file->getClientOriginalExtension()) ?: null;
        $storedName = (string) Str::uuid().($extension ? ".{$extension}" : '');
        $directory = "tasks/{$task->id}/attachments";
        $path = "{$directory}/{$storedName}";
        $stored = false;

        try {
            $stored = Storage::disk($disk)->putFileAs($directory, $file, $storedName);
            if (! $stored) {
                throw ValidationException::withMessages(['file' => ['Nao foi possivel armazenar o arquivo enviado.']]);
            }

            return DB::transaction(function () use ($task, $file, $user, $disk, $storedName, $path, $extension): Attachment {
                $attachment = $this->attachments->create([
                    'task_id' => $task->id,
                    'original_name' => $file->getClientOriginalName(),
                    'stored_name' => $storedName,
                    'path' => $path,
                    'disk' => $disk,
                    'mime_type' => (string) $file->getMimeType(),
                    'extension' => $extension,
                    'size' => (int) $file->getSize(),
                    'uploaded_by_user_id' => $user?->id,
                ]);

                $this->auditLogs->record($user, 'UPLOAD', 'ATTACHMENT', $attachment->id, null, $this->auditState($attachment));

                return $attachment;
            });
        } catch (Throwable $exception) {
            if ($stored) {
                Storage::disk($disk)->delete($path);
            }

            throw $exception;
        }
    }

    public function download(Attachment $attachment): StreamedResponse
    {
        $disk = Storage::disk($attachment->disk);

        abort_unless($disk->exists($attachment->path), 404, 'Arquivo do anexo nao encontrado.');

        return $disk->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
        ]);
    }

    public function delete(Attachment $attachment, ?User $user): void
    {
        DB::transaction(function () use ($attachment, $user): void {
            $before = $this->auditState($attachment);
            $deleted = $this->attachments->softDelete($attachment);

            $this->auditLogs->record($user, 'DELETE', 'ATTACHMENT', $deleted->id, $before, $this->auditState($deleted));
        });
    }

    private function ensureTaskAcceptsUploads(Task $task): void
    {
        if ($task->trashed()) {
            throw ValidationException::withMessages(['task_id' => ['Nao e permitido anexar arquivos a uma tarefa excluida.']]);
        }
    }

    private function ensureAllowedFile(UploadedFile $file): void
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($extension, config('attachments.allowed_extensions', []), true)) {
            throw ValidationException::withMessages(['file' => ['O tipo de arquivo informado nao e permitido.']]);
        }

        if ((int) $file->getSize() > (int) config('attachments.max_size_bytes')) {
            throw ValidationException::withMessages(['file' => ['O arquivo deve ter no maximo 10 MB.']]);
        }
    }

    private function auditState(Attachment $attachment): array
    {
        return [
            'id' => $attachment->id,
            'task_id' => $attachment->task_id,
            'original_name' => $attachment->original_name,
            'stored_name' => $attachment->stored_name,
            'path' => $attachment->path,
            'disk' => $attachment->disk,
            'mime_type' => $attachment->mime_type,
            'extension' => $attachment->extension,
            'size' => $attachment->size,
            'uploaded_by_user_id' => $attachment->uploaded_by_user_id,
            'deleted_at' => $attachment->deleted_at?->toISOString(),
        ];
    }
}
