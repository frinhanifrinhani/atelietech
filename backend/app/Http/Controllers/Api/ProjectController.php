<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelProjectRequest;
use App\Http\Requests\ChangeProjectStatusRequest;
use App\Http\Requests\CompleteProjectRequest;
use App\Http\Requests\MoveProjectRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\ProjectStageMovementResource;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectController extends Controller
{
    public function __construct(private readonly ProjectService $projects)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return ProjectResource::collection($this->projects->list($request->query()));
    }

    public function kanban(Request $request): JsonResponse
    {
        $stages = $this->projects->kanban($request->query())->map(fn ($stage): array => [
            'id' => $stage->id,
            'name' => $stage->name,
            'sort_order' => $stage->sort_order,
            'is_active' => $stage->is_active,
            'require_completed_tasks' => $stage->require_completed_tasks,
            'projects' => $stage->currentProjects->map(fn ($project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'iteration_number' => $project->iteration_number,
                'current_process_stage' => $project->currentProcessStage ? [
                    'id' => $project->currentProcessStage->id,
                    'name' => $project->currentProcessStage->name,
                    'sort_order' => $project->currentProcessStage->sort_order,
                    'require_completed_tasks' => $project->currentProcessStage->require_completed_tasks,
                ] : null,
                'status' => $project->status ? [
                    'id' => $project->status->id,
                    'entity_type' => $project->status->entity_type,
                    'slug' => $project->status->slug,
                    'name' => $project->status->name,
                ] : null,
                'client' => $project->client ? [
                    'id' => $project->client->id,
                    'company_name' => $project->client->company_name,
                ] : null,
            ])->values(),
        ])->values();

        return response()->json([
            'data' => [
                'stages' => $stages,
            ],
        ]);
    }

    public function show(Project $project): ProjectResource
    {
        return new ProjectResource($this->projects->show($project->id));
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = $this->projects->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Projeto cadastrado com sucesso.',
            'data' => (new ProjectResource($project))->resolve($request),
        ], 201);
    }

    public function update(UpdateProjectRequest $request, Project $project): ProjectResource
    {
        return new ProjectResource($this->projects->update($project, $request->validated(), $request->user()));
    }

    public function status(ChangeProjectStatusRequest $request, Project $project): ProjectResource
    {
        return new ProjectResource(
            $this->projects->changeStatus($project, $request->string('status')->toString(), $request->user())
        );
    }

    public function move(MoveProjectRequest $request, Project $project): ProjectResource
    {
        return new ProjectResource(
            $this->projects->moveStage(
                $project,
                (int) $request->integer('to_process_stage_id'),
                $request->input('justification'),
                $request->user(),
            )
        );
    }

    public function startIteration(Request $request, Project $project): ProjectResource
    {
        return new ProjectResource($this->projects->startNewIteration($project, $request->user()));
    }

    public function complete(CompleteProjectRequest $request, Project $project): ProjectResource
    {
        return new ProjectResource($this->projects->complete($project, $request->input('conclusion_notes'), $request->user()));
    }

    public function cancel(CancelProjectRequest $request, Project $project): ProjectResource
    {
        return new ProjectResource($this->projects->cancel($project, $request->input('cancellation_notes'), $request->user()));
    }

    public function movements(Project $project): AnonymousResourceCollection
    {
        return ProjectStageMovementResource::collection($this->projects->movements($project));
    }

    public function destroy(Request $request, Project $project): JsonResponse
    {
        $this->projects->delete($project, $request->user());

        return response()->json(null, 204);
    }
}
