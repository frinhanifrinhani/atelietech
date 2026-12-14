<?php

namespace App\Services;

use App\Models\ProcessStage;
use App\Models\Project;
use App\Models\Status;
use App\Models\User;
use App\Repositories\ProcessStageRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessStageService
{
    public function __construct(
        private readonly ProcessStageRepository $stages,
        private readonly AuditLogService $auditLogs,
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function list(array $filters = []): Collection
    {
        return $this->stages->list($filters);
    }

    public function show(int $id): ProcessStage
    {
        $stage = $this->stages->find($id);

        abort_if(! $stage, 404, 'Etapa do processo nao encontrada.');

        return $stage;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, ?User $user): ProcessStage
    {
        unset($data['sort_order'], $data['is_active']);

        return DB::transaction(function () use ($data, $user): ProcessStage {
            $stage = $this->stages->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'sort_order' => $this->stages->nextSortOrder(),
                'is_active' => true,
                'require_completed_tasks' => (bool) ($data['require_completed_tasks'] ?? false),
            ]);

            $this->auditLogs->record(
                user: $user,
                operation: 'CREATE',
                entityType: 'PROCESS_STAGE',
                entityId: $stage->id,
                previousState: null,
                newState: $this->auditState($stage),
            );

            return $stage;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(ProcessStage $stage, array $data, ?User $user): ProcessStage
    {
        unset($data['sort_order'], $data['is_active']);

        return DB::transaction(function () use ($stage, $data, $user): ProcessStage {
            $before = $this->auditState($stage);
            $updated = $this->stages->update($stage, $data);

            $this->auditLogs->record(
                user: $user,
                operation: 'UPDATE',
                entityType: 'PROCESS_STAGE',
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
            $before = $this->stages->list()->map(fn (ProcessStage $stage): array => $this->auditState($stage))->all();
            $updated = $this->stages->reorderByIds($orderedIds);

            $this->auditLogs->record(
                user: $user,
                operation: 'REORDER',
                entityType: 'PROCESS_STAGE',
                entityId: null,
                previousState: ['stages' => $before],
                newState: ['stages' => $updated->map(fn (ProcessStage $stage): array => $this->auditState($stage))->all()],
            );

            return $updated;
        });
    }

    public function changeStatus(ProcessStage $stage, bool $isActive, ?User $user): ProcessStage
    {
        return DB::transaction(function () use ($stage, $isActive, $user): ProcessStage {
            if (! $isActive) {
                $this->ensureCanInactivate($stage);
            }

            $before = $this->auditState($stage);
            $updated = $this->stages->update($stage, ['is_active' => $isActive]);

            $this->auditLogs->record(
                user: $user,
                operation: $isActive ? 'ACTIVATE' : 'INACTIVATE',
                entityType: 'PROCESS_STAGE',
                entityId: $updated->id,
                previousState: $before,
                newState: $this->auditState($updated),
            );

            return $updated;
        });
    }

    private function ensureCanInactivate(ProcessStage $stage): void
    {
        $hasActiveProjects = Project::query()
            ->where('current_process_stage_id', $stage->id)
            ->whereHas('status', function ($status): void {
                $status
                    ->where('entity_type', Status::PROJECT)
                    ->where('slug', Status::PROJECT_ACTIVE);
            })
            ->exists();

        if ($hasActiveProjects) {
            throw ValidationException::withMessages([
                'is_active' => ['Existem projetos ativos posicionados nesta etapa.'],
            ]);
        }
    }

    /** @param array<int, int> $orderedIds */
    private function validateReorder(array $orderedIds): void
    {
        if ($orderedIds === []) {
            throw ValidationException::withMessages([
                'stages' => ['Informe ao menos uma etapa para reordenar.'],
            ]);
        }

        if (count($orderedIds) !== count(array_unique($orderedIds))) {
            throw ValidationException::withMessages([
                'stages' => ['A lista de etapas nao pode conter duplicidades.'],
            ]);
        }

        $existingIds = $this->stages->list()->pluck('id')->all();
        sort($existingIds);
        $submittedIds = $orderedIds;
        sort($submittedIds);

        if ($existingIds !== $submittedIds) {
            throw ValidationException::withMessages([
                'stages' => ['A reordenacao deve incluir todas as etapas existentes uma unica vez.'],
            ]);
        }
    }

    private function auditState(ProcessStage $stage): array
    {
        return [
            'id' => $stage->id,
            'name' => $stage->name,
            'description' => $stage->description,
            'sort_order' => $stage->sort_order,
            'is_active' => $stage->is_active,
            'require_completed_tasks' => $stage->require_completed_tasks,
            'created_at' => $stage->created_at?->toISOString(),
            'updated_at' => $stage->updated_at?->toISOString(),
        ];
    }
}