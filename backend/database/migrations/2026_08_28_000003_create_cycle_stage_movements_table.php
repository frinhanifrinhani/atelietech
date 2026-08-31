<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cycle_stage_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cycle_id')->constrained('cycles');
            $table->foreignId('from_process_stage_id')->nullable()->constrained('process_stages');
            $table->foreignId('to_process_stage_id')->constrained('process_stages');
            $table->foreignId('moved_by_user_id')->constrained('users');
            $table->integer('pending_tasks_count')->default(0);
            $table->text('pending_tasks_justification')->nullable();
            $table->timestampTz('moved_at');
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['cycle_id', 'moved_at']);
            $table->index('to_process_stage_id');
            $table->index('moved_by_user_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table cycle_stage_movements add constraint cycle_stage_movements_pending_tasks_count_positive_check check (pending_tasks_count >= 0)');
            DB::statement('alter table cycle_stage_movements add constraint cycle_stage_movements_pending_tasks_justification_check check (pending_tasks_count = 0 or pending_tasks_justification is not null)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cycle_stage_movements');
    }
};
