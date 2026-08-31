<?php

namespace App\Services;

use App\Models\Status;
use App\Models\TaskWorkflowStage;
use App\Models\User;
use App\Repositories\TaskRepository;
use App\Repositories\TaskWorkflowStageRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskWorkflowStageService
{
    private const TERMINAL_TASK_STATUS_SLUGS = [
        Status::TASK_COMPLETED,
        Status::TASK_CANCELED,
    ];

    public function __construct(
        private readonly TaskWorkflowStageRepository $stages,
        private readonly TaskRepository $tasks,
        private readonly AuditLogService $auditLogs,
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function list(array $filters = []): Collection
    {
        return $this->stages->list($filters);
    }

    public function show(int $id): TaskWorkflowStage
    {
        $stage = $this->stages->find($id);

        abort_if(! $stage, 404, 'Raia do fluxo de tarefas nao encontrada.');

        return $stage;
    }

    public function finalStatusOptions(): Collection
    {
        return Status::query()
            ->where('entity_type', Status::TASK)
            ->whereIn('slug', self::TERMINAL_TASK_STATUS_SLUGS)
            ->where('is_active', true)
            ->orderByRaw("case slug when 'CONCLUIDA' then 1 when 'CANCELADA' then 2 else 3 end")
            ->orderBy('name')
            ->get();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, ?User $user): TaskWorkflowStage
    {
        unset($data['sort_order'], $data['is_active']);

        return DB::transaction(function () use ($data, $user): TaskWorkflowStage {
            $payload = $this->normalizePayload($data);
            $this->validateState($payload);

            if ($payload['is_initial']) {
                $this->clearCurrentInitial();
            }

            $stage = $this->stages->create(array_merge($payload, [
                'sort_order' => $this->stages->nextSortOrder(),
                'is_active' => true,
            ]));

            $this->auditLogs->record(
                user: $user,
                operation: 'CREATE',
                entityType: 'TASK_WORKFLOW_STAGE',
                entityId: $stage->id,
                previousState: null,
                newState: $this->auditState($stage),
            );

            return $stage;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(TaskWorkflowStage $stage, array $data, ?User $user): TaskWorkflowStage
    {
        unset($data['sort_order'], $data['is_active']);

        return DB::transaction(function () use ($stage, $data, $user): TaskWorkflowStage {
            $before = $this->auditState($stage);
            $payload = $this->normalizePayload(array_merge([
                'name' => $stage->name,
                'description' => $stage->description,
                'is_initial' => $stage->is_initial,
                'is_final' => $stage->is_final,
                'final_status_id' => $stage->final_status_id,
            ], $data));

            $this->validateState($payload);

            if ($payload['is_initial']) {
                $this->clearCurrentInitial($stage->id);
            }

            $updated = $this->stages->update($stage, $payload);

            $this->auditLogs->record(
                user: $user,
                operation: 'UPDATE',
                entityType: 'TASK_WORKFLOW_STAGE',
                entityId: $updated->id,
                previousState: $before,
                newState: $this->auditState($updated),
            );

            return $updated;
        });
    }

    /** @param array<int, int> $orderedIds */
    public function reorder(array $orderedIds, ?User $user): Collection
    {
        return DB::transaction(function () use ($orderedIds, $user): Collection {
            $this->validateReorder($orderedIds);
            $before = $this->stages->list()->map(fn (TaskWorkflowStage $stage): array => $this->auditState($stage))->all();
            $updated = $this->stages->reorderByIds($orderedIds);

            $this->auditLogs->record(
                user: $user,
                operation: 'REORDER',
                entityType: 'TASK_WORKFLOW_STAGE',
                entityId: null,
                previousState: ['stages' => $before],
                newState: ['stages' => $updated->map(fn (TaskWorkflowStage $stage): array => $this->auditState($stage))->all()],
            );

            return $updated;
        });
    }

    public function changeStatus(TaskWorkflowStage $stage, bool $isActive, ?User $user): TaskWorkflowStage
    {
        return DB::transaction(function () use ($stage, $isActive, $user): TaskWorkflowStage {
            if (! $isActive && $stage->is_initial) {
                throw ValidationException::withMessages([
                    'is_active' => ['A raia inicial nao pode ser inativada. Defina outra raia como inicial antes de inativa-la.'],
                ]);
            }

            if (! $isActive && $this->tasks->activeTasksInNonFinalStage($stage) > 0) {
                throw ValidationException::withMessages([
                    'is_active' => ['Nao e possivel inativar uma raia com tarefas nao finalizadas posicionadas nela.'],
                ]);
            }

            $before = $this->auditState($stage);
            $updated = $this->stages->update($stage, [
                'is_active' => $isActive,
                'is_initial' => $isActive ? $stage->is_initial : false,
            ]);

            $this->auditLogs->record(
                user: $user,
                operation: $isActive ? 'ACTIVATE' : 'INACTIVATE',
                entityType: 'TASK_WORKFLOW_STAGE',
                entityId: $updated->id,
                previousState: $before,
                newState: $this->auditState($updated),
            );

            return $updated;
        });
    }

    /** @param array<string, mixed> $data */
    private function normalizePayload(array $data): array
    {
        $isFinal = (bool) ($data['is_final'] ?? false);

        return [
            'name' => trim((string) ($data['name'] ?? '')),
            'description' => array_key_exists('description', $data) && $data['description'] !== null
                ? trim((string) $data['description'])
                : null,
            'is_initial' => (bool) ($data['is_initial'] ?? false),
            'is_final' => $isFinal,
            'final_status_id' => $isFinal ? ($data['final_status_id'] ?? null) : null,
        ];
    }

    /** @param array<string, mixed> $payload */
    private function validateState(array $payload): void
    {
        if ($payload['name'] === '') {
            throw ValidationException::withMessages([
                'name' => ['O nome da raia e obrigatorio.'],
            ]);
        }

        if ($payload['is_initial'] && $payload['is_final']) {
            throw ValidationException::withMessages([
                'is_initial' => ['A raia inicial nao pode ser tambem uma raia final.'],
            ]);
        }

        if (! $payload['is_final']) {
            return;
        }

        if (! $payload['final_status_id']) {
            throw ValidationException::withMessages([
                'final_status_id' => ['Informe o status final da raia.'],
            ]);
        }

        $isValidFinalStatus = Status::query()
            ->whereKey($payload['final_status_id'])
            ->where('entity_type', Status::TASK)
            ->whereIn('slug', self::TERMINAL_TASK_STATUS_SLUGS)
            ->where('is_active', true)
            ->exists();

        if (! $isValidFinalStatus) {
            throw ValidationException::withMessages([
                'final_status_id' => ['O status final deve ser um status terminal de tarefa.'],
            ]);
        }
    }

    private function clearCurrentInitial(?int $exceptId = null): void
    {
        $current = $this->stages->initialActiveForUpdate();

        if ($current && $current->id !== $exceptId) {
            $this->stages->update($current, ['is_initial' => false]);
        }
    }

    /** @param array<int, int> $orderedIds */
    private function validateReorder(array $orderedIds): void
    {
        if ($orderedIds === []) {
            throw ValidationException::withMessages([
                'stages' => ['Informe ao menos uma raia para reordenar.'],
            ]);
        }

        if (count($orderedIds) !== count(array_unique($orderedIds))) {
            throw ValidationException::withMessages([
                'stages' => ['A lista de raias nao pode conter duplicidades.'],
            ]);
        }

        $existingIds = $this->stages->list()->pluck('id')->all();
        sort($existingIds);
        $submittedIds = $orderedIds;
        sort($submittedIds);

        if ($existingIds !== $submittedIds) {
            throw ValidationException::withMessages([
                'stages' => ['A reordenacao deve incluir todas as raias existentes uma unica vez.'],
            ]);
        }
    }

    private function auditState(TaskWorkflowStage $stage): array
    {
        return [
            'id' => $stage->id,
            'name' => $stage->name,
            'description' => $stage->description,
            'sort_order' => $stage->sort_order,
            'is_active' => $stage->is_active,
            'is_initial' => $stage->is_initial,
            'is_final' => $stage->is_final,
            'final_status_id' => $stage->final_status_id,
            'created_at' => $stage->created_at?->toISOString(),
            'updated_at' => $stage->updated_at?->toISOString(),
        ];
    }
}
