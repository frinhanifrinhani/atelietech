<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ProcessStage;
use App\Models\Project;
use App\Models\ProjectStageMovement;
use App\Models\Status;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TaskWorkflowStage;
use App\Models\User;
use App\Repositories\ClientRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\ProjectStageMovementRepository;
use App\Repositories\StatusRepository;
use App\Repositories\TaskRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectService
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly ProjectStageMovementRepository $movements,
        private readonly ClientRepository $clients,
        private readonly StatusRepository $statuses,
        private readonly TaskRepository $tasks,
        private readonly AuditLogService $auditLogs,
        private readonly SprintClosureHistory $sprintHistory,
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

    /** @param array<string, mixed> $filters */
    public function kanban(array $filters = []): Collection
    {
        return $this->projects->kanban($filters);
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
                'iteration_number' => 1,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            if ($user) {
                $project->participants()->syncWithoutDetaching([$user->id]);
            }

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
        unset($data['status_id'], $data['current_process_stage_id'], $data['iteration_number']);

        if (array_key_exists('client_id', $data)) {
            $data['client_id'] = $this->activeClient((int) $data['client_id'])->id;
        }

        return DB::transaction(function () use ($project, $data, $user): Project {
            $before = $this->auditState($project->load(['client', 'status', 'currentProcessStage']));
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
            $project = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            if (in_array($project->status?->slug, [Status::PROJECT_COMPLETED, Status::PROJECT_CANCELED], true)) {
                throw ValidationException::withMessages(['status' => ['Projetos concluídos ou cancelados não podem ser reabertos.']]);
            }
            $before = $this->auditState($project->load(['client', 'status', 'currentProcessStage']));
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

    public function moveStage(Project $project, int $toProcessStageId, ?string $justification, ?User $user): Project
    {
        return DB::transaction(function () use ($project, $toProcessStageId, $justification, $user): Project {
            $project = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $project->load(['client', 'status', 'currentProcessStage']);

            $toStage = $this->activeStage($toProcessStageId);

            if ($project->current_process_stage_id === $toStage->id) {
                throw ValidationException::withMessages([
                    'to_process_stage_id' => ['A etapa de destino deve ser diferente da etapa atual.'],
                ]);
            }

            $pendingTasksCount = $this->pendingTasksCount($project, $project->currentProcessStage);
            if ($pendingTasksCount > 0 && $project->currentProcessStage?->require_completed_tasks) {
                throw ValidationException::withMessages([
                    'to_process_stage_id' => ["Nao e possivel mover o projeto. Existem {$pendingTasksCount} tarefas pendentes nesta etapa."],
                ]);
            }

            if ($pendingTasksCount > 0 && trim((string) $justification) === '') {
                throw ValidationException::withMessages([
                    'justification' => ['Informe uma justificativa para mover com tarefas pendentes.'],
                ]);
            }

            $before = $this->auditState($project);
            $fromStageId = $project->current_process_stage_id;
            $updated = $this->projects->update($project, ['current_process_stage_id' => $toStage->id]);
            $movement = $this->movements->create([
                'project_id' => $updated->id,
                'iteration_number' => $updated->iteration_number,
                'from_process_stage_id' => $fromStageId,
                'to_process_stage_id' => $toStage->id,
                'moved_by_user_id' => $user?->id,
                'pending_tasks_count' => $pendingTasksCount,
                'pending_tasks_justification' => $pendingTasksCount > 0 ? $justification : null,
                'moved_at' => now(),
            ]);

            $this->auditLogs->record(
                user: $user,
                operation: 'MOVE',
                entityType: 'PROJECT',
                entityId: $updated->id,
                previousState: $before,
                newState: [
                    'project' => $this->auditState($updated),
                    'movement' => $this->movementAuditState($movement),
                ],
                justification: $justification,
            );

            return $updated;
        });
    }

    public function startNewIteration(Project $project, ?User $user): Project
    {
        return DB::transaction(function () use ($project, $user): Project {
            $project = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $project->load(['client', 'status', 'currentProcessStage']);

            if (in_array($project->status?->slug, [Status::PROJECT_CANCELED, Status::PROJECT_INACTIVE], true)) {
                throw ValidationException::withMessages([
                    'project' => ['Projetos cancelados ou inativos nao podem iniciar nova iteracao.'],
                ]);
            }

            $stage = $this->initialStage();
            $activeStatus = $this->projectStatus(Status::PROJECT_ACTIVE);
            $before = $this->auditState($project);
            $nextIteration = $project->iteration_number + 1;
            $fromStageId = $project->current_process_stage_id;

            $updated = $this->projects->update($project, [
                'status_id' => $activeStatus->id,
                'current_process_stage_id' => $stage->id,
                'iteration_number' => $nextIteration,
            ]);

            $movement = $this->movements->create([
                'project_id' => $updated->id,
                'iteration_number' => $updated->iteration_number,
                'from_process_stage_id' => $fromStageId,
                'to_process_stage_id' => $stage->id,
                'moved_by_user_id' => $user?->id,
                'pending_tasks_count' => 0,
                'pending_tasks_justification' => null,
                'moved_at' => now(),
            ]);

            $this->auditLogs->record(
                user: $user,
                operation: 'START_ITERATION',
                entityType: 'PROJECT',
                entityId: $updated->id,
                previousState: $before,
                newState: [
                    'project' => $this->auditState($updated),
                    'movement' => $this->movementAuditState($movement),
                ],
                justification: 'Inicio de nova iteracao do projeto',
            );

            return $updated;
        });
    }

    public function complete(Project $project, ?string $notes, ?User $user): Project
    {
        return $this->setFunctionalStatus($project, Status::PROJECT_COMPLETED, 'COMPLETE', $notes, $user);
    }

    public function cancel(Project $project, ?string $notes, ?User $user): Project
    {
        if (trim((string) $notes) === '') throw ValidationException::withMessages(['cancellation_notes' => ['Informe uma justificativa para o cancelamento.']]);

        return DB::transaction(function () use ($project, $notes, $user): Project {
            $project = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $project->load(['client', 'status', 'currentProcessStage']);
            if (in_array($project->status?->slug, [Status::PROJECT_COMPLETED, Status::PROJECT_CANCELED], true)) {
                throw ValidationException::withMessages(['status' => ['Projetos concluídos ou cancelados não podem mudar de status.']]);
            }
            $before = $this->auditState($project);
            $cancelStatus = Status::query()->where('entity_type', Status::TASK)->where('slug', Status::TASK_CANCELED)->lockForUpdate()->first();
            if (! $cancelStatus) throw ValidationException::withMessages(['status' => ['O status de tarefa cancelada não está configurado.']]);
            $tasks = Task::query()->where('project_id', $project->id)->whereHas('status', fn ($query) => $query
                ->where('entity_type', Status::TASK)->whereNotIn('slug', [Status::TASK_COMPLETED, Status::TASK_CANCELED]))->lockForUpdate()->get();
            if ($tasks->isNotEmpty()) {
                $lane = TaskWorkflowStage::query()->where('is_final', true)->where('final_status_id', $cancelStatus->id)
                    ->orderByDesc('is_active')->orderBy('sort_order')->orderBy('id')->first();
                if (! $lane) {
                    $name = 'Cancelada (projeto)';
                    $suffix = 1;
                    while (TaskWorkflowStage::query()->where('name', $name)->exists()) $name = 'Cancelada (projeto '.++$suffix.')';
                    $lane = TaskWorkflowStage::query()->create(['name' => $name, 'description' => 'Tarefas canceladas junto com o projeto.', 'sort_order' => ((int) TaskWorkflowStage::query()->max('sort_order')) + 1, 'is_active' => true, 'is_initial' => false, 'is_final' => true, 'final_status_id' => $cancelStatus->id]);
                    $this->auditLogs->record($user, 'CREATE', 'TASK_WORKFLOW_STAGE', $lane->id, null, ['id' => $lane->id, 'name' => $lane->name], 'Raia criada para cancelamento de projeto');
                }
                foreach ($tasks as $task) {
                    $old = ['project_id' => $task->project_id, 'sprint_id' => $task->sprint_id, 'status_id' => $task->status_id];
                    $task->update(['status_id' => $cancelStatus->id, 'current_workflow_stage_id' => $lane->id, 'completed_at' => now()]);
                    $this->auditLogs->record($user, 'CANCEL', 'TASK', $task->id, $old, ['project_id' => $task->project_id, 'sprint_id' => $task->sprint_id, 'status_id' => $task->status_id], 'Cancelamento do projeto: '.$notes);
                }
            }
            $sprints = Sprint::query()->where('project_id', $project->id)->whereIn('status', ['PLANEJAMENTO', 'INICIADA'])->lockForUpdate()->get();
            foreach ($sprints as $sprint) {
                $this->sprintHistory->capture($sprint, 'CANCELAMENTO');
                $old = ['project_id' => $sprint->project_id, 'number' => $sprint->number, 'status' => $sprint->status];
                $sprint->update(['status' => 'CANCELADA', 'actual_finished_at' => now()]);
                $this->auditLogs->record($user, 'CANCEL', 'SPRINT', $sprint->id, $old, ['project_id' => $sprint->project_id, 'number' => $sprint->number, 'status' => $sprint->status], 'Cancelamento do projeto: '.$notes);
            }
            $updated = $this->projects->update($project, ['status_id' => $this->projectStatus(Status::PROJECT_CANCELED)->id]);
            $this->auditLogs->record($user, 'CANCEL', 'PROJECT', $updated->id, $before, $this->auditState($updated), $notes);
            return $updated;
        });
    }

    public function delete(Project $project, ?User $user): void
    {
        DB::transaction(function () use ($project, $user): void {
            $before = $this->auditState($project->load(['client', 'status', 'currentProcessStage']));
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

    public function movements(Project $project): Collection
    {
        return $this->movements->listForProject($project);
    }

    private function setFunctionalStatus(Project $project, string $statusSlug, string $operation, ?string $notes, ?User $user): Project
    {
        $status = $this->projectStatus($statusSlug);

        return DB::transaction(function () use ($project, $status, $operation, $notes, $user): Project {
            $project = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $project->load(['client', 'status', 'currentProcessStage']);
            if (in_array($project->status?->slug, [Status::PROJECT_COMPLETED, Status::PROJECT_CANCELED], true)) {
                throw ValidationException::withMessages(['status' => ['Projetos concluídos ou cancelados não podem mudar de status.']]);
            }
            if ($project->sprints()->where('status', 'INICIADA')->exists()) {
                throw ValidationException::withMessages(['status' => ['Finalize a sprint iniciada antes de concluir o projeto.']]);
            }
            if ($project->tasks()->whereHas('status', fn ($query) => $query->where('entity_type', Status::TASK)
                ->whereNotIn('slug', [Status::TASK_COMPLETED, Status::TASK_CANCELED]))->exists()) {
                throw ValidationException::withMessages(['status' => ['Resolva as tarefas pendentes antes de concluir o projeto.']]);
            }
            $before = $this->auditState($project);
            $updated = $this->projects->update($project, ['status_id' => $status->id]);

            $this->auditLogs->record(
                user: $user,
                operation: $operation,
                entityType: 'PROJECT',
                entityId: $updated->id,
                previousState: $before,
                newState: $this->auditState($updated),
                justification: $notes,
            );

            return $updated;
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

        if ($client->status?->entity_type !== Status::CLIENT || $client->status?->slug !== Status::CLIENT_ACTIVE) {
            throw ValidationException::withMessages([
                'client_id' => ['O cliente selecionado esta inativo e nao pode receber novos projetos.'],
            ]);
        }

        return $client;
    }

    private function initialStage(): ProcessStage
    {
        $stage = ProcessStage::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        if (! $stage) {
            throw ValidationException::withMessages([
                'current_process_stage_id' => ['Nao existe etapa ativa para iniciar o projeto.'],
            ]);
        }

        return $stage;
    }

    private function activeStage(int $stageId): ProcessStage
    {
        $stage = ProcessStage::query()->whereKey($stageId)->first();

        if (! $stage || ! $stage->is_active) {
            throw ValidationException::withMessages([
                'to_process_stage_id' => ['A etapa de destino deve existir e estar ativa.'],
            ]);
        }

        return $stage;
    }

    private function pendingTasksCount(Project $project, ?ProcessStage $stage): int
    {
        if (! $stage) {
            return 0;
        }

        return $this->tasks->pendingCountForProjectStage($project, $stage);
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
        $project->loadMissing(['client', 'status', 'currentProcessStage']);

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
            'current_process_stage' => $project->currentProcessStage ? [
                'id' => $project->currentProcessStage->id,
                'name' => $project->currentProcessStage->name,
            ] : null,
            'iteration_number' => $project->iteration_number,
            'name' => $project->name,
            'description' => $project->description,
            'created_at' => $project->created_at?->toISOString(),
            'updated_at' => $project->updated_at?->toISOString(),
            'deleted_at' => $project->deleted_at?->toISOString(),
        ];
    }

    private function movementAuditState(ProjectStageMovement $movement): array
    {
        $movement->loadMissing(['fromStage', 'toStage', 'movedBy']);

        return [
            'id' => $movement->id,
            'iteration_number' => $movement->iteration_number,
            'from_process_stage' => $movement->fromStage ? [
                'id' => $movement->fromStage->id,
                'name' => $movement->fromStage->name,
            ] : null,
            'to_process_stage' => [
                'id' => $movement->toStage->id,
                'name' => $movement->toStage->name,
            ],
            'moved_by' => $movement->movedBy ? [
                'id' => $movement->movedBy->id,
                'name' => $movement->movedBy->name,
            ] : null,
            'pending_tasks_count' => $movement->pending_tasks_count,
            'pending_tasks_justification' => $movement->pending_tasks_justification,
            'moved_at' => $movement->moved_at?->toISOString(),
        ];
    }
}




