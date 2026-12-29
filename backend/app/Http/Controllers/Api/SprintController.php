<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Status;
use App\Services\AuditLogService;
use App\Services\SprintClosureHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SprintController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogs, private readonly SprintClosureHistory $history) {}

    public function index(Project $project)
    {
        return response()->json(['data' => $project->sprints()->orderBy('number')->get()->map(fn (Sprint $sprint) => $this->resource($sprint))]);
    }

    public function taskOptions(Project $project)
    {
        $sprints = $project->sprints()->whereIn('status', ['PLANEJAMENTO', 'INICIADA'])
            ->orderBy('number')->get(['id', 'number', 'status']);
        return response()->json(['data' => $sprints->map(fn (Sprint $sprint) => [
            'id' => $sprint->id, 'number' => $sprint->number, 'name' => 'Sprint-'.$sprint->number, 'status' => $sprint->status,
        ])]);
    }

    public function history(Project $project, Sprint $sprint)
    {
        abort_unless($sprint->project_id === $project->id, 404);
        return response()->json(['data' => $this->history->list($sprint)]);
    }

    public function store(Request $request, Project $project)
    {
        $data = $request->validate([
            'description' => ['nullable', 'string'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ]);
        $sprint = DB::transaction(function () use ($project, $data, $request) {
            $locked = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $number = $locked->sprints()->max('number');
            $sprint = $locked->sprints()->create([...$data, 'number' => $number === null ? 0 : $number + 1, 'status' => 'PLANEJAMENTO']);
            $this->auditLogs->record($request->user(), 'CREATE', 'SPRINT', $sprint->id, null, $this->resource($sprint));
            return $sprint;
        });
        return response()->json(['data' => $this->resource($sprint)], 201);
    }

    public function update(Request $request, Project $project, Sprint $sprint)
    {
        abort_unless($sprint->project_id === $project->id, 404);
        $data = $request->validate([
            'description' => ['nullable', 'string'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ]);
        $sprint = DB::transaction(function () use ($project, $sprint, $data, $request) {
            Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $sprint = Sprint::query()->whereKey($sprint->id)->lockForUpdate()->firstOrFail();
            if ($sprint->status === 'FINALIZADA') throw ValidationException::withMessages(['sprint' => ['Uma sprint finalizada não pode ser editada.']]);
            $before = $this->resource($sprint);
            $sprint->update($data);
            $this->auditLogs->record($request->user(), 'UPDATE', 'SPRINT', $sprint->id, $before, $this->resource($sprint));
            return $sprint;
        });
        return response()->json(['data' => $this->resource($sprint)]);
    }

    public function status(Request $request, Project $project, Sprint $sprint)
    {
        abort_unless($sprint->project_id === $project->id, 404);
        $data = $request->validate(['status' => ['required', Rule::in(['INICIADA', 'FINALIZADA'])]]);
        $permission = $data['status'] === 'INICIADA' ? 'sprints.start' : 'sprints.finish';
        abort_unless($request->user()->hasPermission($permission), 403, 'Acesso negado.');
        $sprint = DB::transaction(function () use ($project, $sprint, $data, $request) {
            Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $sprint = Sprint::query()->whereKey($sprint->id)->lockForUpdate()->firstOrFail();
            if ($data['status'] === 'INICIADA') {
                if ($sprint->status !== 'PLANEJAMENTO') throw ValidationException::withMessages(['status' => ['Somente uma sprint em planejamento pode ser iniciada.']]);
                if (! $sprint->starts_on || ! $sprint->ends_on) throw ValidationException::withMessages(['status' => ['Informe as datas da sprint antes de iniciá-la.']]);
                if (Sprint::query()->where('project_id', $project->id)->where('status', 'INICIADA')->exists()) throw ValidationException::withMessages(['status' => ['Já existe uma sprint iniciada neste projeto.']]);
            } else {
                if ($sprint->status !== 'INICIADA') throw ValidationException::withMessages(['status' => ['Somente uma sprint iniciada pode ser finalizada.']]);
                if ($sprint->tasks()->whereHas('status', fn ($query) => $query->where('slug', '!=', Status::TASK_COMPLETED))->exists()) throw ValidationException::withMessages(['status' => ['Conclua ou mova as tarefas pendentes antes de finalizar a sprint.']]);
                $this->history->capture($sprint, 'FINALIZACAO');
            }
            $before = $this->resource($sprint);
            $sprint->update(['status' => $data['status'], ($data['status'] === 'INICIADA' ? 'actual_started_at' : 'actual_finished_at') => now()]);
            $this->auditLogs->record($request->user(), 'UPDATE', 'SPRINT', $sprint->id, $before, $this->resource($sprint));
            return $sprint;
        });
        return response()->json(['data' => $this->resource($sprint)]);
    }

    private function resource(Sprint $sprint): array
    {
        return ['id' => $sprint->id, 'project_id' => $sprint->project_id, 'number' => $sprint->number,
            'name' => 'Sprint-'.$sprint->number, 'description' => $sprint->description,
            'starts_on' => $sprint->starts_on?->format('Y-m-d'), 'ends_on' => $sprint->ends_on?->format('Y-m-d'), 'status' => $sprint->status,
            'actual_started_at' => $sprint->actual_started_at?->toISOString(), 'actual_finished_at' => $sprint->actual_finished_at?->toISOString()];
    }
}
