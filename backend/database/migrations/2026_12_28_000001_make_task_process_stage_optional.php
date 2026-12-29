<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            Schema::table('tasks', function (Blueprint $table): void {
                $table->dropForeign(['process_stage_id']);
            });
        }
        Schema::table('tasks', function (Blueprint $table): void {
            $table->foreignId('process_stage_id')->nullable()->change();
        });
        if (DB::getDriverName() === 'mysql') {
            Schema::table('tasks', function (Blueprint $table): void {
                $table->foreign('process_stage_id')->references('id')->on('process_stages');
            });
        }
    }

    public function down(): void
    {
        if (DB::table('tasks')->whereNull('process_stage_id')->exists()) {
            throw new RuntimeException('Não é possível reverter: existem tarefas sem etapa de processo.');
        }

        if (DB::getDriverName() === 'mysql') {
            Schema::table('tasks', function (Blueprint $table): void {
                $table->dropForeign(['process_stage_id']);
            });
        }
        Schema::table('tasks', function (Blueprint $table): void {
            $table->foreignId('process_stage_id')->nullable(false)->change();
        });
        if (DB::getDriverName() === 'mysql') {
            Schema::table('tasks', function (Blueprint $table): void {
                $table->foreign('process_stage_id')->references('id')->on('process_stages');
            });
        }
    }
};
