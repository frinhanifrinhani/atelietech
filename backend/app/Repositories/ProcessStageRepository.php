<?php

namespace App\Repositories;

use App\Models\ProcessStage;
use Illuminate\Database\Eloquent\Collection;

class ProcessStageRepository
{
    /** @param array<string, mixed> $filters */
    public function list(array $filters = []): Collection
    {
        $query = ProcessStage::query();

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null && $filters['is_active'] !== '') {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOL));
        }

        return $query
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function find(int $id): ?ProcessStage
    {
        return ProcessStage::query()->find($id);
    }

    public function create(array $data): ProcessStage
    {
        return ProcessStage::query()->create($data);
    }

    public function update(ProcessStage $stage, array $data): ProcessStage
    {
        $stage->fill($data);
        $stage->save();

        return $stage->refresh();
    }

    public function nextSortOrder(): int
    {
        return ((int) ProcessStage::query()->max('sort_order')) + 1;
    }

    /** @param array<int, int> $orderedIds */
    public function reorderByIds(array $orderedIds): Collection
    {
        foreach ($orderedIds as $index => $id) {
            ProcessStage::query()
                ->whereKey($id)
                ->update(['sort_order' => $index + 1]);
        }

        return $this->list();
    }
}
