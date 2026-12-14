<?php

namespace App\Repositories;

use App\Models\TaskWorkflowStage;
use Illuminate\Database\Eloquent\Collection;

class TaskWorkflowStageRepository
{
    /** @param array<string, mixed> $filters */
    public function list(array $filters = []): Collection
    {
        $query = TaskWorkflowStage::query()->with('finalStatus');

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null && $filters['is_active'] !== '') {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOL));
        }

        return $query
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function find(int $id): ?TaskWorkflowStage
    {
        return TaskWorkflowStage::query()->with('finalStatus')->find($id);
    }

    public function initialActiveForUpdate(): ?TaskWorkflowStage
    {
        return TaskWorkflowStage::query()
            ->where('is_active', true)
            ->where('is_initial', true)
            ->lockForUpdate()
            ->first();
    }

    public function create(array $data): TaskWorkflowStage
    {
        return TaskWorkflowStage::query()->create($data)->load('finalStatus');
    }

    public function update(TaskWorkflowStage $stage, array $data): TaskWorkflowStage
    {
        $stage->fill($data);
        $stage->save();

        return $stage->refresh()->load('finalStatus');
    }

    public function nextSortOrder(): int
    {
        return ((int) TaskWorkflowStage::query()->max('sort_order')) + 1;
    }

    /** @param array<int, int> $orderedIds */
    public function reorderByIds(array $orderedIds): Collection
    {
        foreach ($orderedIds as $index => $id) {
            TaskWorkflowStage::query()
                ->whereKey($id)
                ->update(['sort_order' => $index + 1]);
        }

        return $this->list();
    }
}
