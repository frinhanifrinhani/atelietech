<?php

namespace App\Services;

use App\Models\Status;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\Project;
use App\Models\User;
use App\Repositories\StatusRepository;
use App\Repositories\SubtaskRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubtaskService
{
    public function __construct(
        private readonly SubtaskRepository $subtasks,
        private readonly StatusRepository $statuses,
        private readonly AuditLogService $auditLogs,
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function listForTask(Task $task, array $filters = []): Collection
    {
        return $this->subtasks->forTask($task, $filters);
    }

    public function show(int $id): Subtask
    {
        $subtask = $this->subtasks->find($id);

        abort_if(! $subtask, 404, 'Subtarefa nao encontrada.');

        return $subtask;
    }

    public function countsForTask(Task $task): array
    {
        return $this->subtasks->countsForTask($task);
    }

    /** @param array<string, mixed> $data */
    public function create(Task $task, array $data, ?User $user): Subtask
    {
        unset($data['task_id'], $data['status_id'], $data['completed_at'], $data['created_by_user_id']);

        return DB::transaction(function () use ($task, $data, $user): Subtask {
            $task = Task::query()->whereKey($task->id)->first();
            if (! $task) {
                throw ValidationException::withMessages(['task_id' => ['Tarefa nao encontrada.']]);
            }

            $status = $this->subtaskStatus(Status::SUBTASK_PENDING);
            $responsibleId = array_key_exists('responsible_user_id', $data) && $data['responsible_user_id']
                ? ProjectAssignee::requireActiveParticipant($task->project, (int) $data['responsible_user_id'], 'responsible_user_id')->id
                : null;
            $collaboratorIds = $this->activeUserIds($task->project, $data['collaborator_user_ids'] ?? [], 'collaborator_user_ids');

            if ($responsibleId) {
                $collaboratorIds = array_values(array_diff($collaboratorIds, [$responsibleId]));
            }

            $subtask = $this->subtasks->create([
                'task_id' => $task->id,
                'status_id' => $status->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'responsible_user_id' => $responsibleId,
                'created_by_user_id' => $user?->id,
                'completed_at' => null,
            ]);

            $this->syncCollaborators($subtask, $collaboratorIds, $user);
            $subtask = $this->subtasks->find($subtask->id);

            $this->auditLogs->record($user, 'CREATE', 'SUBTASK', $subtask->id, null, $this->auditState($subtask));

            return $subtask;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Subtask $subtask, array $data, ?User $user): Subtask
    {
        unset($data['task_id'], $data['status_id'], $data['responsible_user_id'], $data['completed_at'], $data['created_by_user_id'], $data['collaborator_user_ids']);

        return DB::transaction(function () use ($subtask, $data, $user): Subtask {
            $before = $this->auditState($subtask);
            $updated = $this->subtasks->update($subtask, [
                'title' => $data['title'] ?? $subtask->title,
                'description' => array_key_exists('description', $data) ? $data['description'] : $subtask->description,
            ]);

            $this->auditLogs->record($user, 'UPDATE', 'SUBTASK', $updated->id, $before, $this->auditState($updated));

            return $updated;
        });
    }

    public function complete(Subtask $subtask, ?User $user): Subtask
    {
        $this->ensurePending($subtask, 'Somente subtarefas pendentes podem ser concluidas.');

        return $this->changeStatus($subtask, Status::SUBTASK_COMPLETED, 'COMPLETE', true, $user);
    }

    public function cancel(Subtask $subtask, ?User $user): Subtask
    {
        $this->ensurePending($subtask, 'Somente subtarefas pendentes podem ser canceladas.');

        return $this->changeStatus($subtask, Status::SUBTASK_CANCELED, 'CANCEL', true, $user);
    }

    public function reopen(Subtask $subtask, ?User $user): Subtask
    {
        if ($subtask->status?->slug === Status::SUBTASK_PENDING) {
            throw ValidationException::withMessages(['status' => ['A subtarefa pendente nao pode ser reaberta.']]);
        }

        return $this->changeStatus($subtask, Status::SUBTASK_PENDING, 'REOPEN', false, $user);
    }

    public function assignResponsible(Subtask $subtask, ?int $userId, ?User $user): Subtask
    {
        return DB::transaction(function () use ($subtask, $userId, $user): Subtask {
            $before = $this->auditState($subtask);
            if ($userId !== null && $subtask->responsible_user_id === $userId) return $subtask;
            $responsibleId = $userId ? ProjectAssignee::requireActiveParticipant($subtask->task->project, $userId, 'responsible_user_id')->id : null;

            if ($responsibleId) {
                $subtask->collaborators()->detach($responsibleId);
            }

            $updated = $this->subtasks->update($subtask, ['responsible_user_id' => $responsibleId]);
            $this->auditLogs->record($user, $responsibleId ? 'ASSIGN_RESPONSIBLE' : 'REMOVE_RESPONSIBLE', 'SUBTASK', $updated->id, $before, $this->auditState($updated));

            return $updated;
        });
    }

    public function addCollaborator(Subtask $subtask, int $userId, ?User $user): Subtask
    {
        return DB::transaction(function () use ($subtask, $userId, $user): Subtask {
            $before = $this->auditState($subtask);
            $collaborator = ProjectAssignee::requireActiveParticipant($subtask->task->project, $userId, 'user_id');

            if ($subtask->responsible_user_id === $collaborator->id) {
                $this->subtasks->update($subtask, ['responsible_user_id' => null]);
                $subtask->refresh();
            }

            if ($subtask->collaborators()->whereKey($collaborator->id)->exists()) {
                throw ValidationException::withMessages(['user_id' => ['Este usuario ja e colaborador da subtarefa.']]);
            }

            $subtask->collaborators()->attach($collaborator->id, [
                'added_by_user_id' => $user?->id,
                'added_at' => now(),
                'created_at' => now(),
            ]);

            $updated = $this->subtasks->find($subtask->id);
            $this->auditLogs->record($user, 'ADD_COLLABORATOR', 'SUBTASK', $updated->id, $before, $this->auditState($updated));

            return $updated;
        });
    }

    public function removeCollaborator(Subtask $subtask, int $userId, ?User $user): Subtask
    {
        return DB::transaction(function () use ($subtask, $userId, $user): Subtask {
            $before = $this->auditState($subtask);
            $subtask->collaborators()->detach($userId);
            $updated = $this->subtasks->find($subtask->id);
            $this->auditLogs->record($user, 'REMOVE_COLLABORATOR', 'SUBTASK', $updated->id, $before, $this->auditState($updated));

            return $updated;
        });
    }

    public function delete(Subtask $subtask, ?User $user): void
    {
        DB::transaction(function () use ($subtask, $user): void {
            $before = $this->auditState($subtask);
            $deleted = $this->subtasks->softDelete($subtask);
            $this->auditLogs->record($user, 'DELETE', 'SUBTASK', $deleted->id, $before, $this->auditState($deleted));
        });
    }

    private function ensurePending(Subtask $subtask, string $message): void
    {
        $subtask->loadMissing('status');

        if ($subtask->status?->slug !== Status::SUBTASK_PENDING) {
            throw ValidationException::withMessages(['status' => [$message]]);
        }
    }

    private function changeStatus(Subtask $subtask, string $slug, string $operation, bool $ended, ?User $user, ?string $duplicateMessage = null): Subtask
    {
        return DB::transaction(function () use ($subtask, $slug, $operation, $ended, $user, $duplicateMessage): Subtask {
            $subtask = Subtask::query()->with('status')->whereKey($subtask->id)->lockForUpdate()->firstOrFail();

            if ($duplicateMessage && $subtask->status?->slug === $slug) {
                throw ValidationException::withMessages(['status' => [$duplicateMessage]]);
            }

            $before = $this->auditState($subtask);
            $updated = $this->subtasks->update($subtask, [
                'status_id' => $this->subtaskStatus($slug)->id,
                'completed_at' => $ended ? now() : null,
            ]);

            $this->auditLogs->record($user, $operation, 'SUBTASK', $updated->id, $before, $this->auditState($updated));

            return $updated;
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

    private function subtaskStatus(string $slug): Status
    {
        $status = $this->statuses->findByEntityAndSlug(Status::SUBTASK, $slug);

        if (! $status) {
            throw ValidationException::withMessages(['status' => ["Status de subtarefa {$slug} nao encontrado."]]);
        }

        return $status;
    }

    private function syncCollaborators(Subtask $subtask, array $collaboratorIds, ?User $user): void
    {
        foreach ($collaboratorIds as $id) {
            $subtask->collaborators()->attach($id, [
                'added_by_user_id' => $user?->id,
                'added_at' => now(),
                'created_at' => now(),
            ]);
        }
    }

    private function auditState(Subtask $subtask): array
    {
        $subtask->loadMissing(['task.project', 'status', 'responsible', 'collaborators']);

        return [
            'id' => $subtask->id,
            'task_id' => $subtask->task_id,
            'status' => $subtask->status ? ['id' => $subtask->status->id, 'entity_type' => $subtask->status->entity_type, 'slug' => $subtask->status->slug, 'name' => $subtask->status->name] : null,
            'responsible_user_id' => $subtask->responsible_user_id,
            'collaborator_user_ids' => $subtask->collaborators->pluck('id')->sort()->values()->all(),
            'title' => $subtask->title,
            'description' => $subtask->description,
            'completed_at' => $subtask->completed_at?->toISOString(),
            'deleted_at' => $subtask->deleted_at?->toISOString(),
        ];
    }
}



