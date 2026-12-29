<?php

namespace App\Http\Middleware;

use App\Models\Project;
use App\Models\Status;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class EnsureProjectActiveForOperations
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) return $next($request);

        $uri = $request->route()?->uri() ?? '';
        $task = $request->route('task');
        $subtask = $request->route('subtask');
        $attachment = $request->route('attachment');
        $project = $request->route('project');
        if ($task) $project = $task->project;
        if ($subtask) $project = $subtask->task?->project;
        if ($attachment) $project = $attachment->task?->project;
        if (! $project && str_ends_with($uri, '/tasks') && $request->input('project_id')) {
            $project = Project::query()->find($request->input('project_id'));
        }
        $isProjectOperation = $task || $subtask || $attachment || str_contains($uri, '/sprints')
            || str_contains($uri, '/participants') || str_contains($uri, 'users/{user}/projects/{project}')
            || (str_ends_with($uri, '/tasks') && $request->input('project_id'));
        if (! $project || ! $isProjectOperation) return $next($request);

        return DB::transaction(function () use ($project, $request, $next): Response {
            $locked = Project::query()->with('status')->whereKey($project->id)->lockForUpdate()->firstOrFail();
            if ($locked->status?->entity_type !== Status::PROJECT || $locked->status?->slug !== Status::PROJECT_ACTIVE) {
                throw ValidationException::withMessages(['project_id' => ['As operações estão disponíveis somente para projetos ativos.']]);
            }
            return $next($request);
        });
    }
}
