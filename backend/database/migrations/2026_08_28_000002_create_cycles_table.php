<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cycles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects');
            $table->foreignId('status_id')->constrained('statuses');
            $table->foreignId('current_process_stage_id')->constrained('process_stages');
            $table->integer('cycle_number');
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('concluded_at')->nullable();
            $table->foreignId('concluded_by_user_id')->nullable()->constrained('users');
            $table->text('conclusion_notes')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['project_id', 'cycle_number']);
            $table->index('project_id');
            $table->index('status_id');
            $table->index('current_process_stage_id');
            $table->index(['project_id', 'status_id']);
            $table->index('deleted_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table cycles add constraint cycles_cycle_number_positive_check check (cycle_number > 0)');
            DB::statement('alter table cycles add constraint cycles_title_not_blank_check check (char_length(trim(title)) > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cycles');
    }
};
