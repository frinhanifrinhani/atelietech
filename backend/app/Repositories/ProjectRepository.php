<?php

namespace App\Repositories;

use App\Models\Project;
use App\Models\Status;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProjectRepository
{
    /** @param array<string, mixed> $filters */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Project::query()->with(['client', 'status']);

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

        $status = strtoupper(trim((string) ($filters['status'] ?? '')));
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

        $sort = (string) ($filters['sort'] ?? 'name');
        $direction = strtolower((string) ($filters['direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedSorts = ['name', 'created_at', 'updated_at'];

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'name';
        }

        return $query
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function find(int $id): ?Project
    {
        return Project::query()->with(['client', 'status'])->find($id);
    }

    public function create(array $data): Project
    {
        return Project::query()->create($data)->load(['client', 'status']);
    }

    public function update(Project $project, array $data): Project
    {
        $project->fill($data);
        $project->save();

        return $project->load(['client', 'status']);
    }

    public function softDelete(Project $project): Project
    {
        $project->delete();

        return $project->load(['client', 'status']);
    }
}
