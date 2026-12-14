<?php

namespace App\Repositories;

use App\Models\Subtask;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

class SubtaskRepository
{
    private const RELATIONS = [
        'task.project.client',
        'task.processStage',
        'status',
        'responsible',
        'createdBy',
        'collaborators',
    ];

    /** @param array<string, mixed> $filters */
    public function forTask(Task $task, array $filters = []): Collection
    {
        $query = Subtask::query()
            ->with(self::RELATIONS)
            ->where('task_id', $task->id);

        $status = strtoupper(trim((string) ($filters['status'] ?? '')));
        if ($status !== '') {
            $query->whereHas('status', fn ($inner) => $inner->where('entity_type', 'SUBTASK')->where('slug', $status));
        }

        return $query->orderBy('created_at')->orderBy('id')->get();
    }

    public function find(int $id): ?Subtask
    {
        return Subtask::query()->with(self::RELATIONS)->find($id);
    }

    public function create(array $data): Subtask
    {
        return Subtask::query()->create($data)->load(self::RELATIONS);
    }

    public function update(Subtask $subtask, array $data): Subtask
    {
        $subtask->fill($data);
        $subtask->save();

        return $subtask->refresh()->load(self::RELATIONS);
    }

    public function softDelete(Subtask $subtask): Subtask
    {
        $subtask->delete();

        return $subtask->load(self::RELATIONS);
    }

    public function countsForTask(Task $task): array
    {
        $counts = Subtask::query()
            ->selectRaw('statuses.slug, count(*) as aggregate')
            ->join('statuses', 'statuses.id', '=', 'subtasks.status_id')
            ->where('subtasks.task_id', $task->id)
            ->whereNull('subtasks.deleted_at')
            ->where('statuses.entity_type', 'SUBTASK')
            ->groupBy('statuses.slug')
            ->pluck('aggregate', 'slug');

        return [
            'total' => (int) $counts->sum(),
            'completed' => (int) ($counts['CONCLUIDA'] ?? 0),
            'pending' => (int) ($counts['PENDENTE'] ?? 0),
            'cancelled' => (int) ($counts['CANCELADA'] ?? 0),
        ];
    }
}
