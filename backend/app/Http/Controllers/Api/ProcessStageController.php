<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeProcessStageStatusRequest;
use App\Http\Requests\ReorderProcessStagesRequest;
use App\Http\Requests\StoreProcessStageRequest;
use App\Http\Requests\UpdateProcessStageRequest;
use App\Http\Resources\ProcessStageResource;
use App\Models\ProcessStage;
use App\Services\ProcessStageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProcessStageController extends Controller
{
    public function __construct(private readonly ProcessStageService $stages)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return ProcessStageResource::collection($this->stages->list($request->query()));
    }

    public function show(ProcessStage $processStage): ProcessStageResource
    {
        return new ProcessStageResource($this->stages->show($processStage->id));
    }

    public function store(StoreProcessStageRequest $request): JsonResponse
    {
        $stage = $this->stages->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Etapa do processo cadastrada com sucesso.',
            'data' => (new ProcessStageResource($stage))->resolve($request),
        ], 201);
    }

    public function update(UpdateProcessStageRequest $request, ProcessStage $processStage): ProcessStageResource
    {
        return new ProcessStageResource(
            $this->stages->update($processStage, $request->validated(), $request->user())
        );
    }

    public function reorder(ReorderProcessStagesRequest $request): AnonymousResourceCollection
    {
        return ProcessStageResource::collection(
            $this->stages->reorder($request->validated('stages'), $request->user())
        );
    }

    public function status(ChangeProcessStageStatusRequest $request, ProcessStage $processStage): ProcessStageResource
    {
        return new ProcessStageResource(
            $this->stages->changeStatus($processStage, $request->boolean('is_active'), $request->user())
        );
    }
}
