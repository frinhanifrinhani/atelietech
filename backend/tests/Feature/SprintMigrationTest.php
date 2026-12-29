<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SprintMigrationTest extends TestCase
{
    public function test_existing_projects_and_tasks_are_linked_to_sprint_zero_without_dates(): void
    {
        $previous = DB::getDefaultConnection();
        config(['database.connections.sprint_migration_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::setDefaultConnection('sprint_migration_test');
        try {
            Schema::create('projects', function (Blueprint $table): void { $table->id(); });
            Schema::create('tasks', function (Blueprint $table): void { $table->id(); $table->foreignId('project_id')->constrained(); });
            DB::table('projects')->insert([['id' => 1], ['id' => 2]]);
            DB::table('tasks')->insert([['id' => 1, 'project_id' => 1], ['id' => 2, 'project_id' => 1], ['id' => 3, 'project_id' => 2]]);
            $migration = require database_path('migrations/2026_12_29_000001_create_sprints_and_link_tasks.php');
            $migration->up();
            $sprints = DB::table('sprints')->orderBy('project_id')->get();
            $this->assertCount(2, $sprints);
            foreach ($sprints as $sprint) {
                $this->assertSame(0, $sprint->number);
                $this->assertNull($sprint->starts_on);
                $this->assertNull($sprint->ends_on);
                $this->assertSame('PLANEJAMENTO', $sprint->status);
                $this->assertSame(0, DB::table('tasks')->where('project_id', $sprint->project_id)->where('sprint_id', '!=', $sprint->id)->count());
                $this->assertSame(0, DB::table('tasks')->where('project_id', $sprint->project_id)->whereNull('sprint_id')->count());
            }
        } finally {
            DB::setDefaultConnection($previous);
            DB::purge('sprint_migration_test');
        }
    }
}
