<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use Illuminate\Support\Facades\DB;

class MovementHistoryController extends Controller
{
    public function project(Project $project) { return $this->history('PROJECT', $project->id); }
    public function task(Task $task) { return $this->history('TASK', $task->id); }
    public function sprint(Project $project, Sprint $sprint)
    {
        abort_unless($sprint->project_id === $project->id, 404);
        return $this->history('SPRINT', $sprint->id);
    }

    private function history(string $type, int $id)
    {
        $logs = AuditLog::query()->with('user:id,name')->where('entity_type', $type)->where('entity_id', $id)
            ->whereIn('operation', ['CREATE', 'MOVE', 'UPDATE', 'COMPLETE', 'CANCEL', 'REOPEN', 'INACTIVATE', 'ACTIVATE'])
            ->orderByDesc('id')->get();
        $statuses = DB::table('statuses')->pluck('name', 'id');
        $sprints = DB::table('sprints')->pluck('number', 'id');
        $status = static function ($state) use ($statuses) {
            $value = $state['status'] ?? ($state['status_id'] ?? null);
            return is_array($value) ? ($value['name'] ?? $value['slug'] ?? null) : ($statuses[$value] ?? $value);
        };
        $entries = $logs->map(function ($log) use ($type, $status, $sprints) {
            $old = $log->previous_state ?? [];
            $new = $log->new_state ?? [];
            $old = $old['project'] ?? $old;
            $new = $new['project'] ?? $new;
            $changes = [];
            $before = $status($old); $after = $status($new);
            if ($before !== $after && ($before !== null || $after !== null)) $changes[] = ['field' => 'Status', 'before' => $before, 'after' => $after];
            if ($type === 'TASK') {
                $a = $old['sprint_id'] ?? null; $b = $new['sprint_id'] ?? null;
                $resolve = static fn ($value) => $value === null ? null : (isset($sprints[$value]) ? 'Sprint-'.$sprints[$value] : 'Sprint #'.$value);
                if ($a !== $b) $changes[] = ['field' => 'Sprint', 'before' => $resolve($a), 'after' => $resolve($b)];
            }
            if (! $changes) return null;
            return ['id' => $log->id, 'occurred_at' => $log->occurred_at?->toISOString(), 'user' => $log->user?->name, 'justification' => $log->justification, 'changes' => $changes];
        })->filter()->values();
        return response()->json(['data' => $entries]);
    }
}
