<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subtasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks');
            $table->foreignId('status_id')->constrained('statuses');
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('task_id');
            $table->index('status_id');
            $table->index('responsible_user_id');
            $table->index('deleted_at');
        });

        Schema::create('subtask_collaborators', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subtask_id')->constrained('subtasks');
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('added_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('added_at');
            $table->timestampTz('created_at')->nullable();

            $table->unique(['subtask_id', 'user_id']);
            $table->index('subtask_id');
            $table->index('user_id');
            $table->index('added_by_user_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table subtasks add constraint subtasks_title_not_blank_check check (char_length(trim(title)) > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subtask_collaborators');
        Schema::dropIfExists('subtasks');
    }
};
