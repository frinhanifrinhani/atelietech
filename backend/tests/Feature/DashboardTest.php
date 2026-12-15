<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Permission;
use App\Models\ProcessStage;
use App\Models\Project;
use App\Models\Role;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskWorkflowStage;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StatusSeeder;
use Database\Seeders\TaskWorkflowStageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_requires_authentication_and_omits_unauthorized_sections(): void
    {
        $this->seed([RolePermissionSeeder::class, StatusSeeder::class]);
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();

        $role = Role::query()->create(['name' => 'Visão parcial', 'slug' => 'dashboard-test', 'is_active' => true]);
        $this->actingAs(User::factory()->create(['role_id' => $role->id]), 'sanctum');
        $this->getJson('/api/v1/dashboard')->assertForbidden();

        $role->permissions()->sync(Permission::query()->whereIn('slug', ['dashboard.view', 'tasks.view'])->pluck('id'));
        $this->actingAs(User::factory()->create(['role_id' => $role->id]), 'sanctum')
            ->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.tasks.open', 0)
            ->assertJsonCount(4, 'data.tasks.by_status')
            ->assertJsonMissingPath('data.clients')
            ->assertJsonMissingPath('data.projects');
    }

    public function test_counts_live_records_and_lists_the_ten_most_recent_active_projects(): void
    {
        $this->seed([RolePermissionSeeder::class, StatusSeeder::class, TaskWorkflowStageSeeder::class]);
        $stageA = $this->stage('A', 2);
        $stageB = $this->stage('B', 1);
        $stageC = $this->stage('C', 2);
        $inactive = $this->stage('D', 3, false);
        $this->stage('E', 4, false);

        $client = $this->client(Status::CLIENT_ACTIVE);
        $this->client(Status::CLIENT_ACTIVE)->delete();
        $this->client(Status::CLIENT_INACTIVE);

        $this->travelTo(now()->subDay());
        for ($i = 0; $i < 9; $i++) {
            $project = $this->project($client, $stageA);
        }
        $this->project($client, $stageB);
        $legacyProject = $this->project($client, $inactive);
        $this->project($client, $stageA)->delete();
        foreach ([Status::PROJECT_COMPLETED, Status::PROJECT_CANCELED, Status::PROJECT_INACTIVE] as $status) {
            $this->project($client, $stageA, $status);
        }
        $this->travelBack();
        $project->touch();

        $taskCounts = [
            Status::TASK_OPEN => 2,
            Status::TASK_IN_PROGRESS => 3,
            Status::TASK_COMPLETED => 4,
            Status::TASK_CANCELED => 1,
        ];
        foreach ($taskCounts as $status => $count) {
            for ($i = 0; $i < $count; $i++) {
                $this->task($project, $status, $i === 0 ? 1 : 2);
            }
        }
        $this->task($project, Status::TASK_OPEN, 2)->delete();

        $response = $this->actAsRole('administrador-geral')->getJson('/api/v1/dashboard')->assertOk();
        $response->assertJsonPath('data.clients.active', 1)
            ->assertJsonPath('data.projects.active', 11)
            ->assertJsonPath('data.projects.completed', 1)
            ->assertJsonPath('data.projects.has_more', true)
            ->assertJsonCount(10, 'data.projects.recent')
            ->assertJsonPath('data.projects.recent.0.id', $project->id)
            ->assertJsonPath('data.projects.recent.1.id', $legacyProject->id)
            ->assertJsonPath('data.projects.recent.0.client.name', $client->company_name)
            ->assertJsonPath('data.projects.recent.0.current_process_stage.id', $stageA->id)
            ->assertJsonPath('data.projects.recent.0.iteration_number', 2)
            ->assertJsonPath('data.tasks.open', 2)
            ->assertJsonPath('data.tasks.in_progress', 3)
            ->assertJsonPath('data.tasks.completed', 4);

        $this->assertSame([$stageB->id, $stageA->id, $stageC->id, $inactive->id], array_column($response->json('data.projects.by_stage'), 'id'));
        $this->assertSame([1, 9, 0, 1], array_column($response->json('data.projects.by_stage'), 'count'));
        $this->assertEquals($taskCounts, array_column($response->json('data.tasks.by_status'), 'count', 'slug'));

        $this->actAsRole('desenvolvedor')->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonMissingPath('data.clients')
            ->assertJsonMissingPath('data.projects.recent.0.client')
            ->assertJsonPath('data.projects.recent.0.id', $project->id)
            ->assertJsonPath('data.tasks.open', 2);
    }

    private function actAsRole(string $slug): self
    {
        $roleId = Role::query()->where('slug', $slug)->value('id');

        return $this->actingAs(User::factory()->create(['role_id' => $roleId]), 'sanctum');
    }

    private function statusId(string $entity, string $slug): int
    {
        return Status::query()->where('entity_type', $entity)->where('slug', $slug)->value('id');
    }

    private function stage(string $name, int $order, bool $active = true): ProcessStage
    {
        return ProcessStage::query()->create(['name' => $name, 'sort_order' => $order, 'is_active' => $active]);
    }

    private function client(string $status): Client
    {
        return Client::query()->create([
            'status_id' => $this->statusId(Status::CLIENT, $status),
            'company_name' => fake()->company(),
            'document_type' => 'CPF',
            'document_number' => fake()->unique()->numerify('###########'),
            'email' => fake()->unique()->safeEmail(),
            'registered_at' => now(),
        ]);
    }

    private function project(Client $client, ProcessStage $stage, string $status = Status::PROJECT_ACTIVE): Project
    {
        return Project::query()->create([
            'client_id' => $client->id,
            'current_process_stage_id' => $stage->id,
            'status_id' => $this->statusId(Status::PROJECT, $status),
            'name' => fake()->company(),
            'description' => 'Projeto para validação do dashboard.',
            'iteration_number' => 2,
        ]);
    }

    private function task(Project $project, string $status, int $iteration): Task
    {
        return Task::query()->create([
            'task_code' => 'TASK-'.fake()->unique()->numerify('######'),
            'project_id' => $project->id,
            'process_stage_id' => $project->current_process_stage_id,
            'current_workflow_stage_id' => TaskWorkflowStage::query()->where('is_initial', true)->value('id'),
            'iteration_number' => $iteration,
            'status_id' => $this->statusId(Status::TASK, $status),
            'title' => 'Tarefa do dashboard',
            'opened_at' => now(),
        ]);
    }
}
