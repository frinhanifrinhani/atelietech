<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddSubtaskCollaboratorRequest;
use App\Http\Requests\AssignSubtaskResponsibleRequest;
use App\Http\Requests\StoreSubtaskRequest;
use App\Http\Requests\UpdateSubtaskRequest;
use App\Http\Resources\SubtaskResource;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use App\Services\SubtaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SubtaskController extends Controller
{
    public function __construct(private readonly SubtaskService $subtasks)
    {
    }

    public function index(Request $request, Task $task): AnonymousResourceCollection
    {
        return SubtaskResource::collection($this->subtasks->listForTask($task, $request->query()));
    }

    public function store(StoreSubtaskRequest $request, Task $task): JsonResponse
    {
        $subtask = $this->subtasks->create($task, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Subtarefa criada com sucesso.',
            'data' => (new SubtaskResource($subtask))->resolve($request),
        ], 201);
    }

    public function show(Subtask $subtask): SubtaskResource
    {
        return new SubtaskResource($this->subtasks->show($subtask->id));
    }

    public function update(UpdateSubtaskRequest $request, Subtask $subtask): SubtaskResource
    {
        return new SubtaskResource($this->subtasks->update($subtask, $request->validated(), $request->user()));
    }

    public function complete(Request $request, Subtask $subtask): SubtaskResource
    {
        return new SubtaskResource($this->subtasks->complete($subtask, $request->user()));
    }

    public function cancel(Request $request, Subtask $subtask): SubtaskResource
    {
        return new SubtaskResource($this->subtasks->cancel($subtask, $request->user()));
    }

    public function reopen(Request $request, Subtask $subtask): SubtaskResource
    {
        return new SubtaskResource($this->subtasks->reopen($subtask, $request->user()));
    }

    public function assignResponsible(AssignSubtaskResponsibleRequest $request, Subtask $subtask): SubtaskResource
    {
        return new SubtaskResource($this->subtasks->assignResponsible(
            $subtask,
            $request->validated('responsible_user_id') ? (int) $request->validated('responsible_user_id') : null,
            $request->user(),
        ));
    }

    public function removeResponsible(Request $request, Subtask $subtask): SubtaskResource
    {
        return new SubtaskResource($this->subtasks->assignResponsible($subtask, null, $request->user()));
    }

    public function addCollaborator(AddSubtaskCollaboratorRequest $request, Subtask $subtask): SubtaskResource
    {
        return new SubtaskResource($this->subtasks->addCollaborator($subtask, (int) $request->validated('user_id'), $request->user()));
    }

    public function removeCollaborator(Request $request, Subtask $subtask, User $user): SubtaskResource
    {
        return new SubtaskResource($this->subtasks->removeCollaborator($subtask, $user->id, $request->user()));
    }

    public function destroy(Request $request, Subtask $subtask): JsonResponse
    {
        $this->subtasks->delete($subtask, $request->user());

        return response()->json(null, 204);
    }
}
