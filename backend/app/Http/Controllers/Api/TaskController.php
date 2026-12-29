<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddTaskCollaboratorRequest;
use App\Http\Requests\AssignTaskResponsibleRequest;
use App\Http\Requests\MoveTaskRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskKanbanStageResource;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $tasks)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return TaskResource::collection($this->tasks->list($request->query()));
    }

    public function kanban(Request $request, Project $project): JsonResponse
    {
        $currentSprint = $project->sprints()->where('status', 'INICIADA')->first(['id', 'number']);
        return response()->json([
            'data' => [
                'project' => [
                    'id' => $project->id,
                    'name' => $project->name,
                    'iteration_number' => $project->iteration_number,
                    'current_process_stage' => $project->currentProcessStage ? [
                        'id' => $project->currentProcessStage->id,
                        'name' => $project->currentProcessStage->name,
                    ] : null,
                ],
                'current_sprint' => $currentSprint ? [
                    'id' => $currentSprint->id,
                    'name' => 'Sprint-'.$currentSprint->number,
                ] : null,
                'sprint_filter_options' => $project->sprints()->orderBy('number')->get(['id', 'number'])
                    ->map(fn ($sprint): array => ['id' => $sprint->id, 'name' => 'Sprint-'.$sprint->number])->values(),
                'stages' => TaskKanbanStageResource::collection($this->tasks->kanban($project->load('currentProcessStage'), $request->query()))->resolve($request),
            ],
        ]);
    }

    public function show(Task $task): TaskResource
    {
        return new TaskResource($this->tasks->show($task->id));
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $this->tasks->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Tarefa cadastrada com sucesso.',
            'data' => (new TaskResource($task))->resolve($request),
        ], 201);
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        return new TaskResource($this->tasks->update($task, $request->validated(), $request->user()));
    }

    public function move(MoveTaskRequest $request, Task $task): TaskResource
    {
        return new TaskResource($this->tasks->move(
            $task,
            (int) ($request->validated('task_workflow_stage_id') ?? $request->validated('current_workflow_stage_id')),
            $request->user(),
            (bool) $request->boolean('confirm_pending_subtasks'),
        ));
    }

    public function assignResponsible(AssignTaskResponsibleRequest $request, Task $task): TaskResource
    {
        return new TaskResource($this->tasks->assignResponsible(
            $task,
            $request->validated('responsible_user_id') ? (int) $request->validated('responsible_user_id') : null,
            $request->user(),
        ));
    }

    public function removeResponsible(Request $request, Task $task): TaskResource
    {
        return new TaskResource($this->tasks->assignResponsible($task, null, $request->user()));
    }

    public function addCollaborator(AddTaskCollaboratorRequest $request, Task $task): TaskResource
    {
        return new TaskResource($this->tasks->addCollaborator($task, (int) $request->validated('user_id'), $request->user()));
    }

    public function removeCollaborator(Request $request, Task $task, User $user): TaskResource
    {
        return new TaskResource($this->tasks->removeCollaborator($task, $user->id, $request->user()));
    }

    public function destroy(Request $request, Task $task): JsonResponse
    {
        $this->tasks->delete($task, $request->user());

        return response()->json(null, 204);
    }
}
