<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeProjectStatusRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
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

    public function destroy(Request $request, Project $project): JsonResponse
    {
        $this->projects->delete($project, $request->user());

        return response()->json(null, 204);
    }
}
