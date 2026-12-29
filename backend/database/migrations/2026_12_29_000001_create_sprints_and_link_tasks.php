<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sprints', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects');
            $table->unsignedInteger('number');
            $table->text('description')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('status', 20)->default('PLANEJAMENTO');
            $table->timestamps();
            $table->unique(['project_id', 'number']);
            $table->index(['project_id', 'status']);
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->foreignId('sprint_id')->nullable()->constrained('sprints');
            $table->index(['project_id', 'sprint_id']);
        });

        DB::table('projects')->orderBy('id')->chunkById(200, function ($projects): void {
            foreach ($projects as $project) {
                $sprintId = DB::table('sprints')->insertGetId([
                    'project_id' => $project->id, 'number' => 0, 'description' => null,
                    'starts_on' => null, 'ends_on' => null, 'status' => 'PLANEJAMENTO',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('tasks')->where('project_id', $project->id)->update(['sprint_id' => $sprintId]);
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('A reversão automática apagaria sprints e vínculos de tarefas; restaure um backup ou planeje uma migração de dados.');
    }
};
