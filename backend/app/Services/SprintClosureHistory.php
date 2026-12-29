<?php

namespace App\Services;

use App\Models\Sprint;
use Illuminate\Support\Facades\DB;

class SprintClosureHistory
{
    public function capture(Sprint $sprint, string $source): void
    {
        $watermark = (int) DB::table('audit_logs')->max('id');
        $tasks = DB::table('tasks')->join('statuses', 'statuses.id', '=', 'tasks.status_id')
            ->where('tasks.sprint_id', $sprint->id)->whereNull('tasks.deleted_at')
            ->select('tasks.id', 'tasks.task_code', 'tasks.title', 'statuses.slug')->get();
        foreach ($tasks as $task) {
            DB::table('sprint_closure_tasks')->insertOrIgnore([
                'sprint_id' => $sprint->id, 'task_id' => $task->id, 'task_code' => $task->task_code,
                'title' => $task->title, 'status' => $task->slug, 'source' => $source, 'audit_watermark' => $watermark, 'recorded_at' => now(),
            ]);
        }
    }

    public function list(Sprint $sprint)
    {
        $items = DB::table('sprint_closure_tasks')->where('sprint_id', $sprint->id)
            ->orderBy('task_code')->get(['task_id', 'task_code', 'title', 'status', 'source', 'recorded_at', 'audit_watermark']);
        if ($items->isEmpty()) return $items;
        $logs = DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->where('audit_logs.entity_type', 'TASK')->where('audit_logs.operation', 'UPDATE')
            ->where('audit_logs.id', '>', $items->min('audit_watermark'))
            ->whereIn('audit_logs.entity_id', $items->pluck('task_id')->all())
            ->orderBy('audit_logs.id')->get(['audit_logs.id', 'audit_logs.entity_id', 'audit_logs.previous_state', 'audit_logs.new_state', 'audit_logs.occurred_at', 'users.name as user_name'])->groupBy('entity_id');
        return $items->map(function ($item) use ($logs): array {
            $changes = $logs->get($item->task_id, collect())->filter(fn ($log) => $log->id > $item->audit_watermark)->map(function ($log): ?array {
                $before = json_decode($log->previous_state ?? '{}', true) ?: [];
                $after = json_decode($log->new_state ?? '{}', true) ?: [];
                $fields = [];
                foreach (['sprint_id', 'title', 'description'] as $field) {
                    if (($before[$field] ?? null) !== ($after[$field] ?? null)) $fields[$field] = ['before' => $before[$field] ?? null, 'after' => $after[$field] ?? null];
                }
                return $fields ? ['occurred_at' => $log->occurred_at, 'user_name' => $log->user_name, 'fields' => $fields] : null;
            })->filter()->values()->all();
            return ['task_id' => $item->task_id, 'task_code' => $item->task_code, 'title' => $item->title,
                'status' => $item->status, 'source' => $item->source, 'recorded_at' => $item->recorded_at, 'changes' => $changes];
        });
    }
}
