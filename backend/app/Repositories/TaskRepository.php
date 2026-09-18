<?php

namespace App\Repositories;

use App\Models\ProcessStage;
use App\Models\Project;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskWorkflowStage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TaskRepository
{
    private const RELATIONS = [
        'project.client',
        'project.status',
        'processStage',
        'workflowStage.finalStatus',
        'status',
        'responsible',
        'createdBy',
        'collaborators',
    ];

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->withSubtaskCounts(Task::query()->with(self::RELATIONS));

        $this->applyFilters($query, $filters);

        return $query
            ->orderBy('opened_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);
    }

    /** @param array<string, mixed> $filters */
    public function kanban(Project $project, array $filters = []): Collection
    {
        return TaskWorkflowStage::query()
            ->where('is_active', true)
            ->with(['tasks' => function ($query) use ($project, $filters): void {
                $this->withSubtaskCounts($query->with(self::RELATIONS))
                    ->where('project_id', $project->id);

                $filters = array_merge([
                    'project_id' => $project->id,
                    'iteration_number' => $project->iteration_number,
                    'process_stage_id' => $project->current_process_stage_id,
                ], $filters);

                $this->applyFilters($query, $filters);
                $query->orderBy('opened_at')->orderBy('id');
            }])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function find(int $id): ?Task
    {
        return $this->withSubtaskCounts(Task::query()->with(self::RELATIONS))->find($id);
    }

    public function create(array $data): Task
    {
        $task = Task::query()->create($data)->load(self::RELATIONS);
        $task->loadCount($this->subtaskCountDefinitions());

        return $task;
    }

    public function update(Task $task, array $data): Task
    {
        $task->fill($data);
        $task->save();

        return $this->find($task->id);
    }

    public function softDelete(Task $task): Task
    {
        $task->delete();

        return $task->load(self::RELATIONS);
    }

    public function nextTaskCode(): string
    {
        $nextId = DB::getDriverName() === 'pgsql'
            ? $this->nextTaskCodeFromPostgresSequence()
            : $this->nextTaskCodeFromCounterTable();

        return 'TASK-'.str_pad((string) $nextId, 6, '0', STR_PAD_LEFT);
    }

    public function pendingCountForProjectStage(Project $project, ProcessStage $stage): int
    {
        return Task::query()
            ->where('project_id', $project->id)
            ->where('iteration_number', $project->iteration_number)
            ->where('process_stage_id', $stage->id)
            ->whereHas('workflowStage', fn ($query) => $query->where('is_final', false))
            ->count();
    }

    public function activeTasksInNonFinalStage(TaskWorkflowStage $stage): int
    {
        if ($stage->is_final) {
            return 0;
        }

        return Task::query()
            ->where('current_workflow_stage_id', $stage->id)
            ->count();
    }

    private function withSubtaskCounts($query)
    {
        return $query->withCount($this->subtaskCountDefinitions());
    }

    private function nextTaskCodeFromPostgresSequence(): int
    {
        $result = DB::selectOne("select nextval('atelie_task_code_seq') as value");

        return (int) $result->value;
    }

    private function nextTaskCodeFromCounterTable(): int
    {
        return DB::transaction(function (): int {
            DB::table('task_code_counters')
                ->where('name', 'tasks')
                ->increment('value');

            return (int) DB::table('task_code_counters')
                ->where('name', 'tasks')
                ->value('value');
        });
    }

    private function subtaskCountDefinitions(): array
    {
        return [
            'subtasks',
            'subtasks as completed_subtasks_count' => fn ($query) => $query->whereHas('status', fn ($status) => $status->where('entity_type', Status::SUBTASK)->where('slug', Status::SUBTASK_COMPLETED)),
            'subtasks as pending_subtasks_count' => fn ($query) => $query->whereHas('status', fn ($status) => $status->where('entity_type', Status::SUBTASK)->where('slug', Status::SUBTASK_PENDING)),
            'subtasks as cancelled_subtasks_count' => fn ($query) => $query->whereHas('status', fn ($status) => $status->where('entity_type', Status::SUBTASK)->where('slug', Status::SUBTASK_CANCELED)),
        ];
    }

    /** @param array<string, mixed> $filters */
    private function applyFilters($query, array $filters): void
    {
        foreach (['project_id', 'process_stage_id', 'iteration_number', 'current_workflow_stage_id', 'responsible_user_id'] as $field) {
            $value = (int) ($filters[$field] ?? 0);
            if ($value > 0) {
                $query->where($field, $value);
            }
        }

        $status = strtoupper(trim((string) ($filters['status'] ?? '')));
        if ($status !== '') {
            $query->whereHas('status', fn ($inner) => $inner->where('entity_type', 'TASK')->where('slug', $status));
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $query->where(function ($inner) use ($needle): void {
                $inner
                    ->whereRaw('LOWER(title) LIKE ?', ["%{$needle}%"])
                    ->orWhereRaw('LOWER(description) LIKE ?', ["%{$needle}%"]);
            });
        }
    }
}




