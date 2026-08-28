<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Project;
use App\Models\Status;
use App\Models\User;
use App\Repositories\ClientRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\StatusRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectService
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly ClientRepository $clients,
        private readonly StatusRepository $statuses,
        private readonly AuditLogService $auditLogs,
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function list(array $filters = []): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 10);
        if (! in_array($perPage, [5, 10, 25, 50], true)) {
            $perPage = 10;
        }

        return $this->projects->paginate($filters, $perPage);
    }

    public function show(int $id): Project
    {
        $project = $this->projects->find($id);

        abort_if(! $project, 404, 'Projeto nao encontrado.');

        return $project;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, ?User $user): Project
    {
        $client = $this->activeClient((int) $data['client_id']);
        $status = $this->projectStatus(Status::PROJECT_ACTIVE);

        return DB::transaction(function () use ($data, $client, $status, $user): Project {
            $project = $this->projects->create([
                'client_id' => $client->id,
                'status_id' => $status->id,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            $this->auditLogs->record(
                user: $user,
                operation: 'CREATE',
                entityType: 'PROJECT',
                entityId: $project->id,
                previousState: null,
                newState: $this->auditState($project),
            );

            return $project;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Project $project, array $data, ?User $user): Project
    {
        unset($data['status_id']);

        if (array_key_exists('client_id', $data)) {
            $data['client_id'] = $this->activeClient((int) $data['client_id'])->id;
        }

        return DB::transaction(function () use ($project, $data, $user): Project {
            $before = $this->auditState($project->load(['client', 'status']));
            $updated = $this->projects->update($project, $data);

            $this->auditLogs->record(
                user: $user,
                operation: 'UPDATE',
                entityType: 'PROJECT',
                entityId: $updated->id,
                previousState: $before,
                newState: $this->auditState($updated),
            );

            return $updated;
        });
    }

    public function changeStatus(Project $project, string $statusSlug, ?User $user): Project
    {
        $status = $this->projectStatus($statusSlug);

        return DB::transaction(function () use ($project, $status, $user): Project {
            $before = $this->auditState($project->load(['client', 'status']));
            $updated = $this->projects->update($project, ['status_id' => $status->id]);

            $this->auditLogs->record(
                user: $user,
                operation: 'UPDATE',
                entityType: 'PROJECT',
                entityId: $updated->id,
                previousState: $before,
                newState: $this->auditState($updated),
                justification: 'Alteracao de status funcional',
            );

            return $updated;
        });
    }

    public function delete(Project $project, ?User $user): void
    {
        DB::transaction(function () use ($project, $user): void {
            $before = $this->auditState($project->load(['client', 'status']));
            $deleted = $this->projects->softDelete($project);

            $this->auditLogs->record(
                user: $user,
                operation: 'DELETE',
                entityType: 'PROJECT',
                entityId: $deleted->id,
                previousState: $before,
                newState: $this->auditState($deleted),
            );
        });
    }

    private function activeClient(int $clientId): Client
    {
        $client = $this->clients->find($clientId);

        if (! $client) {
            throw ValidationException::withMessages([
                'client_id' => ['Cliente nao encontrado.'],
            ]);
        }

        return $client;
    }

    private function projectStatus(string $slug): Status
    {
        $status = $this->statuses->findByEntityAndSlug(Status::PROJECT, $slug);

        if (! $status) {
            throw ValidationException::withMessages([
                'status' => ["Status de projeto {$slug} nao encontrado."],
            ]);
        }

        return $status;
    }

    private function auditState(Project $project): array
    {
        return [
            'id' => $project->id,
            'client' => $project->client ? [
                'id' => $project->client->id,
                'company_name' => $project->client->company_name,
            ] : null,
            'status' => $project->status ? [
                'id' => $project->status->id,
                'entity_type' => $project->status->entity_type,
                'slug' => $project->status->slug,
                'name' => $project->status->name,
            ] : null,
            'name' => $project->name,
            'description' => $project->description,
            'created_at' => $project->created_at?->toISOString(),
            'updated_at' => $project->updated_at?->toISOString(),
            'deleted_at' => $project->deleted_at?->toISOString(),
        ];
    }
}
