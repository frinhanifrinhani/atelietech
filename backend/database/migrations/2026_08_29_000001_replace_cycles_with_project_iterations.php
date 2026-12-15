<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('cycle_stage_movements');
        Schema::dropIfExists('cycles');

        DB::table('role_permissions')
            ->whereIn('permission_id', DB::table('permissions')->select('id')->where('slug', 'like', 'cycles.%'))
            ->delete();
        DB::table('permissions')->where('slug', 'like', 'cycles.%')->delete();
        DB::table('statuses')->where('entity_type', 'CYCLE')->delete();

        Schema::table('projects', function (Blueprint $table): void {
            $table->foreignId('current_process_stage_id')
                ->nullable()
                ->after('status_id')
                ->constrained('process_stages');
            $table->integer('iteration_number')->default(1)->after('current_process_stage_id');

            $table->index('current_process_stage_id');
            $table->index(['status_id', 'current_process_stage_id']);
        });

        $initialStageId = DB::table('process_stages')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->value('id');

        if ($initialStageId) {
            DB::table('projects')
                ->whereNull('deleted_at')
                ->whereNull('current_process_stage_id')
                ->update([
                    'current_process_stage_id' => $initialStageId,
                    'iteration_number' => 1,
                    'updated_at' => now(),
                ]);
        }

        Schema::create('project_stage_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects');
            $table->integer('iteration_number');
            $table->foreignId('from_process_stage_id')->nullable()->constrained('process_stages');
            $table->foreignId('to_process_stage_id')->constrained('process_stages');
            $table->foreignId('moved_by_user_id')->nullable()->constrained('users');
            $table->integer('pending_tasks_count')->default(0);
            $table->text('pending_tasks_justification')->nullable();
            $table->timestampTz('moved_at');
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['project_id', 'iteration_number', 'moved_at'], 'psm_project_iteration_moved_index');
            $table->index('to_process_stage_id');
            $table->index('moved_by_user_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table statuses drop constraint if exists statuses_entity_type_check');
            DB::statement("alter table statuses add constraint statuses_entity_type_check check (entity_type in ('CLIENT', 'PROJECT', 'TASK', 'SUBTASK'))");
            DB::statement('alter table projects add constraint projects_iteration_number_positive_check check (iteration_number >= 1)');
            DB::statement('alter table project_stage_movements add constraint project_stage_movements_iteration_number_positive_check check (iteration_number >= 1)');
            DB::statement('alter table project_stage_movements add constraint project_stage_movements_pending_tasks_count_positive_check check (pending_tasks_count >= 0)');
            DB::statement('alter table project_stage_movements add constraint project_stage_movements_pending_tasks_justification_check check (pending_tasks_count = 0 or pending_tasks_justification is not null)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_stage_movements');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table projects drop constraint if exists projects_iteration_number_positive_check');
            DB::statement('alter table statuses drop constraint if exists statuses_entity_type_check');
            DB::statement("alter table statuses add constraint statuses_entity_type_check check (entity_type in ('CLIENT', 'PROJECT', 'CYCLE', 'TASK', 'SUBTASK'))");
        }

        if (Schema::hasColumn('projects', 'current_process_stage_id')) {
            Schema::table('projects', function (Blueprint $table): void {
                $table->dropForeign(['current_process_stage_id']);
                $table->dropIndex(['current_process_stage_id']);
                $table->dropIndex(['status_id', 'current_process_stage_id']);
                $table->dropColumn(['current_process_stage_id', 'iteration_number']);
            });
        }
    }
};