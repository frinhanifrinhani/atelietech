<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table): void {
            $table->id();
            $table->string('task_code', 20)->unique();
            $table->foreignId('project_id')->constrained('projects');
            $table->foreignId('process_stage_id')->constrained('process_stages');
            $table->integer('iteration_number');
            $table->foreignId('current_workflow_stage_id')->constrained('task_workflow_stages');
            $table->foreignId('status_id')->constrained('statuses');
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->timestampTz('opened_at');
            $table->date('due_date')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('project_id');
            $table->index('process_stage_id');
            $table->index('iteration_number');
            $table->index('current_workflow_stage_id');
            $table->index('status_id');
            $table->index('responsible_user_id');
            $table->index(['project_id', 'iteration_number', 'process_stage_id', 'current_workflow_stage_id'], 'tasks_project_iteration_stage_workflow_index');
            $table->index('due_date');
            $table->index('deleted_at');
        });

        Schema::create('task_collaborators', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks');
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('added_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('added_at');
            $table->timestampTz('created_at')->nullable();

            $table->unique(['task_id', 'user_id']);
            $table->index('task_id');
            $table->index('user_id');
            $table->index('added_by_user_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table tasks add constraint tasks_iteration_number_positive_check check (iteration_number >= 1)');
            DB::statement('alter table tasks add constraint tasks_title_not_blank_check check (char_length(trim(title)) > 0)');
            DB::statement('alter table tasks add constraint tasks_task_code_not_blank_check check (char_length(trim(task_code)) > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('task_collaborators');
        Schema::dropIfExists('tasks');
    }
};
