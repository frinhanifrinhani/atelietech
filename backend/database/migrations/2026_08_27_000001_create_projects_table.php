<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('status_id')->constrained('statuses');
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('client_id');
            $table->index('status_id');
            $table->index('name');
            $table->index('deleted_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("alter table projects add constraint projects_name_not_blank_check check (char_length(trim(name)) > 0)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
