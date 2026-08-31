<?php

namespace App\Repositories;

use App\Models\ProcessStage;
use App\Models\Project;
use App\Models\Status;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProjectRepository
{
    /** @param array<string, mixed> $filters */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Project::query()->with(['client', 'status', 'currentProcessStage']);

        $this->applyFilters($query, $filters);

        $sort = (string) ($filters['sort'] ?? 'name');
        $direction = strtolower((string) ($filters['direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedSorts = ['name', 'created_at', 'updated_at', 'iteration_number'];

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'name';
        }

        return $query
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($perPage);
    }

    /** @param array<string, mixed> $filters */
    public function kanban(array $filters = []): Collection
    {
        return ProcessStage::query()
            ->where('is_active', true)
            ->with(['currentProjects' => function ($query) use ($filters): void {
                $query
                    ->select([
                        'id',
                        'client_id',
                        'status_id',
                        'current_process_stage_id',
                        'iteration_number',
                        'name',
                        'created_at',
                        'updated_at',
                    ])
                    ->with([
                        'client:id,company_name',
                        'status:id,entity_type,slug,name',
                        'currentProcessStage:id,name,sort_order,require_completed_tasks',
                    ]);

                $this->applyFilters($query, $filters, defaultActiveStatus: true);

                $query->orderBy('name')->orderBy('id');
            }])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function find(int $id): ?Project
    {
        return Project::query()->with(['client', 'status', 'currentProcessStage'])->find($id);
    }

    public function create(array $data): Project
    {
        return Project::query()->create($data)->load(['client', 'status', 'currentProcessStage']);
    }

    public function update(Project $project, array $data): Project
    {
        $project->fill($data);
        $project->save();

        return $project->load(['client', 'status', 'currentProcessStage']);
    }

    public function softDelete(Project $project): Project
    {
        $project->delete();

        return $project->load(['client', 'status', 'currentProcessStage']);
    }

    /** @param array<string, mixed> $filters */
    private function applyFilters($query, array $filters, bool $defaultActiveStatus = false): void
    {
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $digits = preg_replace('/\D+/', '', $search);
            $needle = mb_strtolower($search);

            $query->where(function ($inner) use ($needle, $digits): void {
                $inner
                    ->whereRaw('LOWER(name) LIKE ?', ["%{$needle}%"])
                    ->orWhereHas('client', function ($client) use ($needle, $digits): void {
                        $client->whereRaw('LOWER(company_name) LIKE ?', ["%{$needle}%"]);

                        if ($digits !== '') {
                            $client->orWhere('document_number', 'like', "%{$digits}%");
                        }
                    });
            });
        }

        $clientId = (int) ($filters['client_id'] ?? 0);
        if ($clientId > 0) {
            $query->where('client_id', $clientId);
        }

        $stageId = (int) ($filters['current_process_stage_id'] ?? 0);
        if ($stageId > 0) {
            $query->where('current_process_stage_id', $stageId);
        }

        $status = strtoupper(trim((string) ($filters['status'] ?? '')));
        if ($defaultActiveStatus && $status === '') {
            $status = Status::PROJECT_ACTIVE;
        }

        if ($status === 'ALL') {
            return;
        }

        if (in_array($status, [
            Status::PROJECT_ACTIVE,
            Status::PROJECT_COMPLETED,
            Status::PROJECT_CANCELED,
            Status::PROJECT_INACTIVE,
        ], true)) {
            $query->whereHas('status', function ($inner) use ($status): void {
                $inner
                    ->where('entity_type', Status::PROJECT)
                    ->where('slug', $status);
            });
        }
    }
}
