<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SprintClosureMigrationTest extends TestCase
{
    public function test_legacy_snapshot_records_available_data_without_inventing_original_closure(): void
    {
        $previous = DB::getDefaultConnection();
        config(['database.connections.sprint_closure_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('sprint_closure_test');
        try {
            Schema::create('sprints', function (Blueprint $table): void { $table->id(); $table->string('status'); });
            Schema::create('statuses', function (Blueprint $table): void { $table->id(); $table->string('slug'); });
            Schema::create('tasks', function (Blueprint $table): void { $table->id(); $table->foreignId('sprint_id')->constrained(); $table->foreignId('status_id')->constrained(); $table->string('task_code'); $table->string('title'); $table->softDeletes(); });
            Schema::create('audit_logs', function (Blueprint $table): void { $table->id(); });
            DB::table('sprints')->insert([['id' => 1, 'status' => 'FINALIZADA'], ['id' => 2, 'status' => 'INICIADA']]);
            DB::table('statuses')->insert(['id' => 1, 'slug' => 'CONCLUIDA']);
            DB::table('tasks')->insert([
                ['id' => 1, 'sprint_id' => 1, 'status_id' => 1, 'task_code' => 'TASK-1', 'title' => 'Título atual'],
                ['id' => 2, 'sprint_id' => 2, 'status_id' => 1, 'task_code' => 'TASK-2', 'title' => 'Em andamento'],
            ]);
            DB::table('audit_logs')->insert(['id' => 3]);
            $migration = require database_path('migrations/2026_12_31_000001_create_sprint_closure_snapshots.php');
            $migration->up();
            $this->assertSame(1, DB::table('sprint_closure_tasks')->count());
            $item = DB::table('sprint_closure_tasks')->first();
            $this->assertSame('LEGADO', $item->source);
            $this->assertSame('Título atual', $item->title);
            $this->assertSame(3, $item->audit_watermark);
            $this->assertNull(DB::table('sprints')->where('id', 1)->value('actual_started_at'));
            $this->assertNull(DB::table('sprints')->where('id', 1)->value('actual_finished_at'));
        } finally {
            DB::setDefaultConnection($previous);
            DB::purge('sprint_closure_test');
        }
    }
}
