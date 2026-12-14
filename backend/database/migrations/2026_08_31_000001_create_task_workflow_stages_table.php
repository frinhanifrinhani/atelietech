<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_workflow_stages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('final_status_id')->nullable()->constrained('statuses');
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->integer('sort_order');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_initial')->default(false);
            $table->boolean('is_final')->default(false);
            $table->timestampsTz();

            $table->index('sort_order');
            $table->index('is_active');
            $table->index('is_initial');
            $table->index('is_final');
            $table->index(['is_active', 'sort_order']);
            $table->index('final_status_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table task_workflow_stages add constraint task_workflow_stages_sort_order_positive_check check (sort_order > 0)');
            DB::statement('alter table task_workflow_stages add constraint task_workflow_stages_name_not_blank_check check (char_length(trim(name)) > 0)');
            DB::statement('alter table task_workflow_stages add constraint task_workflow_stages_final_status_required_check check ((is_final = false and final_status_id is null) or (is_final = true and final_status_id is not null))');
            DB::statement('alter table task_workflow_stages add constraint task_workflow_stages_initial_not_final_check check (not (is_initial = true and is_final = true))');
            DB::statement('create unique index task_workflow_stages_one_active_initial_unique on task_workflow_stages (is_initial) where is_initial = true and is_active = true');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('task_workflow_stages');
    }
};
