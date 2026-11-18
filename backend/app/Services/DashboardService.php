<?php

namespace App\Services;

use App\Models\ProcessStage;
use App\Models\Project;
use App\Models\Status;
use App\Models\User;
use App\Repositories\DashboardRepository;

class DashboardService
{
    private const PROJECT_LIMIT = 10;

    public function __construct(
        private DashboardRepository $repository,
        private AuthorizationService $authorization,
    ) {}

    public function summary(User $user): array
    {
        $permissions = $this->authorization->effectivePermissions($user);
        $canViewClients = in_array('clients.view', $permissions, true);
        $summary = [];

        if ($canViewClients) {
            $summary['clients'] = ['active' => $this->repository->clientCount()];
        }

        if (in_array('projects.view', $permissions, true)) {
            $summary['projects'] = $this->projects($canViewClients);
        }

        if (in_array('tasks.view', $permissions, true)) {
            $statuses = $this->repository->taskCounts();
            $counts = $statuses->pluck('tasks_count', 'slug');

            $summary['tasks'] = [
                'open' => (int) $counts->get(Status::TASK_OPEN, 0),
                'in_progress' => (int) $counts->get(Status::TASK_IN_PROGRESS, 0),
                'completed' => (int) $counts->get(Status::TASK_COMPLETED, 0),
                'by_status' => $statuses->map(fn (Status $status): array => [
                    'slug' => $status->slug,
                    'name' => $status->name,
                    'count' => (int) $status->tasks_count,
                ]),
            ];
        }

        return $summary;
    }

    private function projects(bool $canViewClients): array
    {
        $counts = $this->repository->projectCounts()->pluck('projects_count', 'slug');
        $recent = $this->repository->recentProjects(self::PROJECT_LIMIT + 1, $canViewClients);

        return [
            'active' => (int) $counts->get(Status::PROJECT_ACTIVE, 0),
            'completed' => (int) $counts->get(Status::PROJECT_COMPLETED, 0),
            'by_stage' => $this->repository->projectsByStage()->map(fn (ProcessStage $stage): array => [
                'id' => $stage->id,
                'name' => $stage->name,
                'count' => (int) $stage->count,
            ]),
            'has_more' => $recent->count() > self::PROJECT_LIMIT,
            'recent' => $recent->take(self::PROJECT_LIMIT)->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'iteration_number' => $project->iteration_number,
                'updated_at' => $project->updated_at?->toISOString(),
                'current_process_stage' => $project->currentProcessStage?->only(['id', 'name']),
                ...($canViewClients ? ['client' => $project->client ? ['id' => $project->client->id, 'name' => $project->client->company_name] : null] : []),
            ]),
        ];
    }
}
