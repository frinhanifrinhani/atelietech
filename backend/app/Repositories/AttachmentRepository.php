<?php

namespace App\Repositories;

use App\Models\Attachment;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

class AttachmentRepository
{
    private const RELATIONS = ['uploadedBy', 'task'];

    public function listForTask(Task $task): Collection
    {
        return Attachment::query()
            ->with(self::RELATIONS)
            ->where('task_id', $task->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function find(int $id): ?Attachment
    {
        return Attachment::query()->with(self::RELATIONS)->find($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Attachment
    {
        return Attachment::query()->create($data)->load(self::RELATIONS);
    }

    public function softDelete(Attachment $attachment): Attachment
    {
        $attachment->delete();

        return $attachment->load(self::RELATIONS);
    }
}
