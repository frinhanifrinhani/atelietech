<?php

namespace App\Repositories;

use App\Models\ProcessStage;
use App\Models\Project;
use App\Models\Status;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class DashboardRepository
{
    public function clientCount(): int
    {
        return Status::query()
            ->where('entity_type', Status::CLIENT)
            ->where('slug', Status::CLIENT_ACTIVE)
            ->withCount('clients')
            ->first()?->clients_count ?? 0;
    }

    public function projectCounts(): Collection
    {
        return Status::query()
            ->where('entity_type', Status::PROJECT)
            ->whereIn('slug', [Status::PROJECT_ACTIVE, Status::PROJECT_COMPLETED])
            ->withCount('projects')
            ->get();
    }

    public function taskCounts(): Collection
    {
        return Status::query()
            ->where('entity_type', Status::TASK)
            ->withCount('tasks')
            ->orderBy('id')
            ->get();
    }

    public function projectsByStage(): Collection
    {
        return ProcessStage::query()
            ->select(['id', 'name'])
            ->withCount(['currentProjects as count' => $this->activeProjects(...)])
            ->where(function (Builder $query): void {
                $query->where('is_active', true)
                    ->orWhereHas('currentProjects', $this->activeProjects(...));
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function recentProjects(int $limit, bool $includeClient): Collection
    {
        $query = Project::query()
            ->select(['id', 'name', 'client_id', 'current_process_stage_id', 'iteration_number', 'updated_at'])
            ->with('currentProcessStage:id,name');

        if ($includeClient) {
            $query->with('client:id,company_name');
        }

        return $this->activeProjects($query)
            ->latest('updated_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    private function activeProjects(Builder $query): Builder
    {
        return $query->whereHas('status', fn (Builder $status) => $status
            ->where('entity_type', Status::PROJECT)
            ->where('slug', Status::PROJECT_ACTIVE));
    }
}
