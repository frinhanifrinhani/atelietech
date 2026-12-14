<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_code_counters', function (Blueprint $table): void {
            $table->string('name')->primary();
            $table->unsignedBigInteger('value')->default(0);
            $table->timestampsTz();
        });

        $maxTaskCode = DB::table('tasks')
            ->where('task_code', 'like', 'TASK-%')
            ->pluck('task_code')
            ->map(fn (string $code): int => preg_match('/^TASK-(\d+)$/', $code, $matches) ? (int) $matches[1] : 0)
            ->max() ?? 0;

        DB::table('task_code_counters')->insert([
            'name' => 'tasks',
            'value' => $maxTaskCode,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('create sequence if not exists atelie_task_code_seq');
            DB::statement(<<<'SQL'
                select setval(
                    'atelie_task_code_seq',
                    greatest(
                        coalesce((select max((substring(task_code from '^TASK-([0-9]+)$'))::bigint) from tasks), 0) + 1,
                        1
                    ),
                    false
                )
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('drop sequence if exists atelie_task_code_seq');
        }

        Schema::dropIfExists('task_code_counters');
    }
};


