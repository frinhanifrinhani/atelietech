<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sprints', function (Blueprint $table): void {
            $table->timestampTz('actual_started_at')->nullable();
            $table->timestampTz('actual_finished_at')->nullable();
        });
        Schema::create('sprint_closure_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sprint_id')->constrained('sprints');
            $table->foreignId('task_id')->constrained('tasks');
            $table->string('task_code', 20);
            $table->string('title', 200);
            $table->string('status', 30);
            $table->string('source', 30);
            $table->unsignedBigInteger('audit_watermark')->default(0);
            $table->timestampTz('recorded_at');
            $table->unique(['sprint_id', 'task_id']);
        });

        $watermark = (int) DB::table('audit_logs')->max('id');
        DB::table('sprints')->where('status', 'FINALIZADA')->orderBy('id')->chunkById(100, function ($sprints) use ($watermark): void {
            foreach ($sprints as $sprint) {
                $tasks = DB::table('tasks')->join('statuses', 'statuses.id', '=', 'tasks.status_id')
                    ->where('tasks.sprint_id', $sprint->id)->whereNull('tasks.deleted_at')
                    ->select('tasks.id', 'tasks.task_code', 'tasks.title', 'statuses.slug')->get();
                foreach ($tasks as $task) {
                    DB::table('sprint_closure_tasks')->insertOrIgnore([
                        'sprint_id' => $sprint->id, 'task_id' => $task->id, 'task_code' => $task->task_code,
                        'title' => $task->title, 'status' => $task->slug, 'source' => 'LEGADO', 'audit_watermark' => $watermark, 'recorded_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('A reversão automática apagaria o histórico preservado das sprints.');
    }
};
