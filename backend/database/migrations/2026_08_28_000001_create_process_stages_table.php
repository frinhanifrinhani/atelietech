<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_stages', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->text('description')->nullable();
            $table->integer('sort_order');
            $table->boolean('is_active')->default(true);
            $table->boolean('require_completed_tasks')->default(false);
            $table->timestampsTz();

            $table->index(['is_active', 'sort_order']);
            $table->index('sort_order');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table process_stages add constraint process_stages_sort_order_positive_check check (sort_order > 0)');
            DB::statement('alter table process_stages add constraint process_stages_name_not_blank_check check (char_length(trim(name)) > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('process_stages');
    }
};
