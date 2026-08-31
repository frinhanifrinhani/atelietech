<?php

namespace App\Repositories;

use App\Models\Project;
use App\Models\ProjectStageMovement;
use Illuminate\Database\Eloquent\Collection;

class ProjectStageMovementRepository
{
    public function create(array $data): ProjectStageMovement
    {
        return ProjectStageMovement::query()->create($data)->load(['fromStage', 'toStage', 'movedBy']);
    }

    public function listForProject(Project $project): Collection
    {
        return ProjectStageMovement::query()
            ->with(['fromStage', 'toStage', 'movedBy'])
            ->where('project_id', $project->id)
            ->orderByDesc('iteration_number')
            ->orderBy('moved_at')
            ->orderBy('id')
            ->get();
    }
}