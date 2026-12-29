<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskWorkflowStage;
use App\Models\User;
use App\Repositories\StatusRepository;
use App\Repositories\TaskRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function __construct(
        private readonly TaskRepository $tasks,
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

        return $this->tasks->paginate($filters, $perPage);
    }

    /** @param array<string, mixed> $filters */
    public function kanban(Project $project, array $filters = []): Collection
    {
        return $this->tasks->kanban($project, $filters);
    }

    public function show(int $id): Task
    {
        $task = $this->tasks->find($id);

        abort_if(! $task, 404, 'Tarefa nao encontrada.');

        return $task;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, ?User $user): Task
    {
        unset(
            $data['process_stage_id'],
            $data['iteration_number'],
            $data['current_workflow_stage_id'],
            $data['task_workflow_stage_id'],
            $data['status_id'],
            $data['opened_at'],
            $data['due_date'],
            $data['started_at'],
            $data['completed_at'],
            $data['created_by_user_id'],
        );

        return DB::transaction(function () use ($data, $user): Task {
            $project = $this->activeProject((int) $data['project_id']);
            Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $sprint = $this->eligibleSprint($project, (int) $data['sprint_id']);
            $workflowStage = $this->initialWorkflowStage();
            $status = $this->taskStatus(Status::TASK_OPEN);
            $responsibleId = array_key_exists('responsible_user_id', $data) && $data['responsible_user_id']
                ? ProjectAssignee::requireActiveParticipant($project, (int) $data['responsible_user_id'], 'responsible_user_id')->id
                : null;
            $collaboratorIds = $this->activeUserIds($project, $data['collaborator_user_ids'] ?? [], 'collaborator_user_ids');

            if ($responsibleId) {
                $collaboratorIds = array_values(array_diff($collaboratorIds, [$responsibleId]));
            }

            $task = $this->tasks->create([
                'task_code' => $this->tasks->nextTaskCode(),
                'project_id' => $project->id,
                'sprint_id' => $sprint->id,
                'iteration_number' => $project->iteration_number,
                'current_workflow_stage_id' => $workflowStage->id,
                'status_id' => $status->id,
                'responsible_user_id' => $responsibleId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'opened_at' => now(),
                'due_date' => null,
                'started_at' => null,
                'completed_at' => null,
                'created_by_user_id' => $user?->id,
            ]);

            $this->syncCollaborators($task, $collaboratorIds, $user);
            $task = $this->tasks->find($task->id);

            $this->auditLogs->record($user, 'CREATE', 'TASK', $task->id, null, $this->auditState($task));

            return $task;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Task $task, array $data, ?User $user): Task
    {
        unset($data['project_id'], $data['process_stage_id'], $data['iteration_number'], $data['current_workflow_stage_id'], $data['status_id'], $data['opened_at'], $data['due_date'], $data['started_at'], $data['completed_at']);

        return DB::transaction(function () use ($task, $data, $user): Task {
            Project::query()->whereKey($task->project_id)->lockForUpdate()->firstOrFail();
            $task = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();
            $payload = array_intersect_key($data, array_flip(['title', 'description']));
            if (array_key_exists('sprint_id', $data)) {
                if ((int) $data['sprint_id'] !== (int) $task->sprint_id) {
                    abort_unless($user?->hasPermission('tasks.transfer_sprint'), 403, 'Acesso negado.');
                }
                $payload['sprint_id'] = $this->eligibleSprint($task->project, (int) $data['sprint_id'])->id;
            }
            $before = $this->auditState($task);
            $updated = $this->tasks->update($task, $payload);

            $this->auditLogs->record($user, 'UPDATE', 'TASK', $updated->id, $before, $this->auditState($updated));

            return $updated;
        });
    }

    public function move(Task $task, int $workflowStageId, ?User $user, bool $confirmPendingSubtasks = false): Task
    {
        return DB::transaction(function () use ($task, $workflowStageId, $user, $confirmPendingSubtasks): Task {
            Project::query()->whereKey($task->project_id)->lockForUpdate()->firstOrFail();
            $task = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail()->load(['workflowStage.finalStatus', 'status']);
            $destination = TaskWorkflowStage::query()->with('finalStatus')->whereKey($workflowStageId)->first();

            if (! $destination || ! $destination->is_active) {
                throw ValidationException::withMessages(['current_workflow_stage_id' => ['A raia de destino deve existir e estar ativa.']]);
            }

            if ($task->sprint?->status === 'FINALIZADA' && $destination->finalStatus?->slug !== Status::TASK_COMPLETED) {
                throw ValidationException::withMessages(['current_workflow_stage_id' => ['Uma tarefa de sprint finalizada não pode voltar a ficar pendente.']]);
            }

            if ($task->current_workflow_stage_id === $destination->id) {
                throw ValidationException::withMessages(['current_workflow_stage_id' => ['A raia de destino deve ser diferente da raia atual.']]);
            }

            $pendingSubtasks = 0;
            if ($destination->finalStatus?->slug === Status::TASK_COMPLETED) {
                $pendingSubtasks = $task->subtasks()->whereHas('status', fn ($status) => $status->where('entity_type', Status::SUBTASK)->where('slug', Status::SUBTASK_PENDING))->count();
                if ($pendingSubtasks > 0 && ! $confirmPendingSubtasks) {
                    throw ValidationException::withMessages(['confirm_pending_subtasks' => ["Esta tarefa possui {$pendingSubtasks} subtarefa(s) pendente(s). Confirme para concluir mesmo assim."]]);
                }
            }

            $before = $this->auditState($task);
            $fromFinal = (bool) $task->workflowStage?->is_final;
            $fromInitial = (bool) $task->workflowStage?->is_initial;
            $payload = ['current_workflow_stage_id' => $destination->id];
            $operation = 'MOVE';

            if ($destination->is_final) {
                $payload['status_id'] = $destination->final_status_id;
                $payload['completed_at'] = now();
                $operation = $destination->finalStatus?->slug === Status::TASK_CANCELED ? 'CANCEL' : 'COMPLETE';
                if (! $task->started_at) {
                    $payload['started_at'] = now();
                }
            } else {
                $payload['status_id'] = $this->taskStatus(Status::TASK_IN_PROGRESS)->id;
                $payload['completed_at'] = null;
                if ($fromInitial && ! $task->started_at) {
                    $payload['started_at'] = now();
                }
                if ($fromFinal) {
                    $operation = 'REOPEN';
                }
            }

            $updated = $this->tasks->update($task, $payload);
            $justification = $pendingSubtasks > 0 && $confirmPendingSubtasks ? "Conclusão confirmada com {$pendingSubtasks} subtarefa(s) pendente(s)." : null;
            $this->auditLogs->record($user, $operation, 'TASK', $updated->id, $before, $this->auditState($updated), $justification);

            return $updated;
        });
    }

    public function assignResponsible(Task $task, ?int $userId, ?User $user): Task
    {
        return DB::transaction(function () use ($task, $userId, $user): Task {
            $before = $this->auditState($task);
            if ($userId !== null && $task->responsible_user_id === $userId) return $task;
            $responsibleId = $userId ? ProjectAssignee::requireActiveParticipant($task->project, $userId, 'responsible_user_id')->id : null;

            if ($responsibleId) {
                $task->collaborators()->detach($responsibleId);
            }

            $updated = $this->tasks->update($task, ['responsible_user_id' => $responsibleId]);
            $this->auditLogs->record($user, $responsibleId ? 'ASSIGN_RESPONSIBLE' : 'REMOVE_RESPONSIBLE', 'TASK', $updated->id, $before, $this->auditState($updated));

            return $updated;
        });
    }

    public function addCollaborator(Task $task, int $userId, ?User $user): Task
    {
        return DB::transaction(function () use ($task, $userId, $user): Task {
            $before = $this->auditState($task);
            $collaborator = ProjectAssignee::requireActiveParticipant($task->project, $userId, 'user_id');

            if ($task->responsible_user_id === $collaborator->id) {
                $this->tasks->update($task, ['responsible_user_id' => null]);
                $task->refresh();
            }

            if ($task->collaborators()->whereKey($collaborator->id)->exists()) {
                throw ValidationException::withMessages(['user_id' => ['Este usuario ja e colaborador da tarefa.']]);
            }

            $task->collaborators()->attach($collaborator->id, [
                'added_by_user_id' => $user?->id,
                'added_at' => now(),
                'created_at' => now(),
            ]);

            $updated = $this->tasks->find($task->id);
            $this->auditLogs->record($user, 'ADD_COLLABORATOR', 'TASK', $updated->id, $before, $this->auditState($updated));

            return $updated;
        });
    }

    public function removeCollaborator(Task $task, int $userId, ?User $user): Task
    {
        return DB::transaction(function () use ($task, $userId, $user): Task {
            $before = $this->auditState($task);
            $task->collaborators()->detach($userId);
            $updated = $this->tasks->find($task->id);
            $this->auditLogs->record($user, 'REMOVE_COLLABORATOR', 'TASK', $updated->id, $before, $this->auditState($updated));

            return $updated;
        });
    }

    public function delete(Task $task, ?User $user): void
    {
        DB::transaction(function () use ($task, $user): void {
            $before = $this->auditState($task);
            $deleted = $this->tasks->softDelete($task);
            $this->auditLogs->record($user, 'DELETE', 'TASK', $deleted->id, $before, $this->auditState($deleted));
        });
    }

    /** @param array<int, int|string> $userIds */
    private function activeUserIds(Project $project, array $userIds, string $field): array
    {
        $ids = array_values(array_unique(array_map('intval', $userIds)));
        foreach ($ids as $id) {
            ProjectAssignee::requireActiveParticipant($project, $id, $field);
        }

        return $ids;
    }

    private function activeProject(int $projectId): Project
    {
        $project = Project::query()->with(['status', 'currentProcessStage'])->find($projectId);

        if (! $project) {
            throw ValidationException::withMessages(['project_id' => ['Projeto nao encontrado.']]);
        }

        if ($project->status?->entity_type !== Status::PROJECT || $project->status?->slug !== Status::PROJECT_ACTIVE) {
            throw ValidationException::withMessages(['project_id' => ['Tarefas so podem ser criadas para projetos ativos.']]);
        }

        return $project;
    }

    private function eligibleSprint(Project $project, int $sprintId): Sprint
    {
        $sprint = Sprint::query()->whereKey($sprintId)->where('project_id', $project->id)
            ->whereIn('status', ['PLANEJAMENTO', 'INICIADA'])->first();
        if (! $sprint) {
            throw ValidationException::withMessages(['sprint_id' => ['Selecione uma sprint em planejamento ou iniciada deste projeto.']]);
        }
        return $sprint;
    }

    private function initialWorkflowStage(): TaskWorkflowStage
    {
        $stage = TaskWorkflowStage::query()->initial()->first();

        if (! $stage) {
            throw ValidationException::withMessages(['current_workflow_stage_id' => ['Nao existe uma raia inicial ativa configurada para o fluxo das tarefas.']]);
        }

        return $stage;
    }

    private function taskStatus(string $slug): Status
    {
        $status = $this->statuses->findByEntityAndSlug(Status::TASK, $slug);

        if (! $status) {
            throw ValidationException::withMessages(['status' => ["Status de tarefa {$slug} nao encontrado."]]);
        }

        return $status;
    }

    private function syncCollaborators(Task $task, array $collaboratorIds, ?User $user): void
    {
        foreach ($collaboratorIds as $id) {
            $task->collaborators()->attach($id, [
                'added_by_user_id' => $user?->id,
                'added_at' => now(),
                'created_at' => now(),
            ]);
        }
    }

    private function auditState(Task $task): array
    {
        $task->loadMissing(['project', 'processStage', 'workflowStage.finalStatus', 'status', 'responsible', 'collaborators']);

        return [
            'id' => $task->id,
            'task_code' => $task->task_code,
            'project_id' => $task->project_id,
            'sprint_id' => $task->sprint_id,
            'process_stage_id' => $task->process_stage_id,
            'iteration_number' => $task->iteration_number,
            'status' => $task->status ? ['id' => $task->status->id, 'entity_type' => $task->status->entity_type, 'slug' => $task->status->slug, 'name' => $task->status->name] : null,
            'responsible_user_id' => $task->responsible_user_id,
            'collaborator_user_ids' => $task->collaborators->pluck('id')->sort()->values()->all(),
            'title' => $task->title,
            'description' => $task->description,
            'opened_at' => $task->opened_at?->toISOString(),
            'due_date' => $task->due_date?->toDateString(),
            'started_at' => $task->started_at?->toISOString(),
            'completed_at' => $task->completed_at?->toISOString(),
            'deleted_at' => $task->deleted_at?->toISOString(),
        ];
    }
}
