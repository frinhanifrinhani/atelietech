<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks');
            $table->string('original_name', 255);
            $table->string('stored_name', 120);
            $table->string('path', 500);
            $table->string('disk', 80);
            $table->string('mime_type', 150);
            $table->string('extension', 20)->nullable();
            $table->unsignedBigInteger('size');
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('task_id');
            $table->index('uploaded_by_user_id');
            $table->index('deleted_at');
            $table->index(['task_id', 'deleted_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table attachments add constraint attachments_original_name_not_blank_check check (char_length(trim(original_name)) > 0)');
            DB::statement('alter table attachments add constraint attachments_stored_name_not_blank_check check (char_length(trim(stored_name)) > 0)');
            DB::statement('alter table attachments add constraint attachments_path_not_blank_check check (char_length(trim(path)) > 0)');
            DB::statement('alter table attachments add constraint attachments_disk_not_blank_check check (char_length(trim(disk)) > 0)');
            DB::statement('alter table attachments add constraint attachments_mime_type_not_blank_check check (char_length(trim(mime_type)) > 0)');
            DB::statement('alter table attachments add constraint attachments_size_positive_check check (size > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
