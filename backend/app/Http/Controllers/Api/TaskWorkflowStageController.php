<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeTaskWorkflowStageStatusRequest;
use App\Http\Requests\ReorderTaskWorkflowStagesRequest;
use App\Http\Requests\StoreTaskWorkflowStageRequest;
use App\Http\Requests\UpdateTaskWorkflowStageRequest;
use App\Http\Resources\TaskFinalStatusResource;
use App\Http\Resources\TaskWorkflowStageResource;
use App\Models\TaskWorkflowStage;
use App\Services\TaskWorkflowStageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaskWorkflowStageController extends Controller
{
    public function __construct(private readonly TaskWorkflowStageService $stages)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return TaskWorkflowStageResource::collection($this->stages->list($request->query()));
    }

    public function finalStatuses(): AnonymousResourceCollection
    {
        return TaskFinalStatusResource::collection($this->stages->finalStatusOptions());
    }

    public function show(TaskWorkflowStage $taskWorkflowStage): TaskWorkflowStageResource
    {
        return new TaskWorkflowStageResource($this->stages->show($taskWorkflowStage->id));
    }

    public function store(StoreTaskWorkflowStageRequest $request): JsonResponse
    {
        $stage = $this->stages->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Raia do fluxo de tarefas cadastrada com sucesso.',
            'data' => (new TaskWorkflowStageResource($stage))->resolve($request),
        ], 201);
    }

    public function update(UpdateTaskWorkflowStageRequest $request, TaskWorkflowStage $taskWorkflowStage): TaskWorkflowStageResource
    {
        return new TaskWorkflowStageResource(
            $this->stages->update($taskWorkflowStage, $request->validated(), $request->user())
        );
    }

    public function reorder(ReorderTaskWorkflowStagesRequest $request): AnonymousResourceCollection
    {
        return TaskWorkflowStageResource::collection(
            $this->stages->reorder($request->validated('stages'), $request->user())
        );
    }

    public function status(ChangeTaskWorkflowStageStatusRequest $request, TaskWorkflowStage $taskWorkflowStage): TaskWorkflowStageResource
    {
        return new TaskWorkflowStageResource(
            $this->stages->changeStatus($taskWorkflowStage, $request->boolean('is_active'), $request->user())
        );
    }
}
