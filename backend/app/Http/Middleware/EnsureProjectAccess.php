<?php

namespace App\Http\Middleware;

use App\Models\Project;
use App\Services\ProjectAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProjectAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->hasPermission('projects.create')) {
            return $next($request);
        }
        $project = $request->route('project');
        $task = $request->route('task');
        $subtask = $request->route('subtask');
        $attachment = $request->route('attachment');
        if ($task) { $project = $task->project; }
        if ($subtask) { $project = $subtask->task?->project; }
        if ($attachment) { $project = $attachment->task?->project; }
        if ($request->isMethod('post') && preg_match('~/tasks$~', $request->path()) && ! $task && ! $project && $request->input('project_id')) {
            $project = Project::find($request->input('project_id'));
            abort_unless(ProjectAccess::allows($user, $project), 404);
        }
        if (($request->route('project') || $task || $subtask || $attachment) && ! ProjectAccess::allows($user, $project)) {
            abort(404);
        }
        return $next($request);
    }
}
