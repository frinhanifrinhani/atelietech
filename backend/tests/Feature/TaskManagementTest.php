<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Permission;
use App\Models\ProcessStage;
use App\Models\Project;
use App\Models\ProjectStageMovement;
use App\Models\Role;
use App\Models\Status;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\TaskWorkflowStage;
use App\Models\User;
use Database\Seeders\ProcessStageSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StatusSeeder;
use Database\Seeders\TaskWorkflowStageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            StatusSeeder::class,
            ProcessStageSeeder::class,
            TaskWorkflowStageSeeder::class,
        ]);
    }

    public function test_project_assignee_lookup_does_not_grant_user_administration(): void
    {
        $project = $this->createProject();
        $developer = $this->createUser('desenvolvedor');
        $project->participants()->attach($developer->id);
        $active = $this->createUser('desenvolvedor', ['name' => 'Pessoa ativa']);
        $inactive = $this->createUser('desenvolvedor', ['name' => 'Pessoa inativa', 'is_active' => false]);

        $response = $this->actingAs($developer, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}/task-assignees")
            ->assertOk()->assertJsonFragment(['id' => $active->id, 'name' => 'Pessoa ativa', 'is_active' => true])
            ->assertJsonMissing(['id' => $inactive->id]);
        $this->assertEqualsCanonicalizing(['id', 'name', 'is_active'], array_keys($response->json('data.0')));
        $this->getJson('/api/v1/users')->assertForbidden();

        $otherProject = $this->createProject(['name' => 'Projeto sem acesso']);
        $this->getJson("/api/v1/projects/{$otherProject->id}/task-assignees")->assertNotFound();

        $viewer = $this->createUserWithPermission('projects.view');
        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}/task-assignees")->assertForbidden();
    }

    public function test_sprints_are_numbered_per_project_and_only_one_can_start(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $other = $this->createProject(['name' => 'Outro projeto']);
        $this->actingAs($admin, 'sanctum');
        $first = $project->sprints()->firstOrFail();
        $this->patchJson("/api/v1/projects/{$project->id}/sprints/{$first->id}/status", ['status' => 'INICIADA'])->assertUnprocessable();
        $this->patchJson("/api/v1/projects/{$project->id}/sprints/{$first->id}", ['description' => 'Plano', 'starts_on' => '2026-01-01', 'ends_on' => '2026-01-15'])->assertOk();
        $this->patchJson("/api/v1/projects/{$project->id}/sprints/{$first->id}/status", ['status' => 'INICIADA'])->assertOk();
        $second = $this->postJson("/api/v1/projects/{$project->id}/sprints", ['starts_on' => '2026-01-16', 'ends_on' => '2026-01-30'])->assertCreated()->assertJsonPath('data.name', 'Sprint-1')->json('data.id');
        $this->patchJson("/api/v1/projects/{$project->id}/sprints/{$second}/status", ['status' => 'INICIADA'])->assertUnprocessable();
        $this->patchJson("/api/v1/projects/{$other->id}/sprints/{$second}/status", ['status' => 'INICIADA'])->assertNotFound();
        $this->postJson("/api/v1/projects/{$project->id}/sprints", ['starts_on' => '2026-02-03', 'ends_on' => '2026-01-01'])->assertUnprocessable();
    }

    public function test_sprint_permissions_are_independent_and_status_actions_require_their_specific_permission(): void
    {
        $project = $this->createProject();
        $sprint = $project->sprints()->firstOrFail();
        $sprint->update(['starts_on' => '2026-01-01', 'ends_on' => '2026-01-15']);
        $starter = $this->createUserWithPermission('sprints.start');
        $this->actingAs($starter, 'sanctum')->getJson("/api/v1/projects/{$project->id}/sprints")->assertForbidden();
        $this->patchJson("/api/v1/projects/{$project->id}/sprints/{$sprint->id}/status", ['status' => 'INICIADA'])->assertOk();
        $this->patchJson("/api/v1/projects/{$project->id}/sprints/{$sprint->id}/status", ['status' => 'FINALIZADA'])->assertForbidden();
        $this->postJson("/api/v1/projects/{$project->id}/sprints", ['starts_on' => '2026-01-16', 'ends_on' => '2026-01-30'])->assertForbidden();
        $finisher = $this->createUserWithPermission('sprints.finish');
        $this->actingAs($finisher, 'sanctum')->patchJson("/api/v1/projects/{$project->id}/sprints/{$sprint->id}/status", ['status' => 'FINALIZADA'])->assertOk();
    }

    public function test_task_sprint_options_do_not_grant_sprint_management_visibility(): void
    {
        $project = $this->createProject();
        $planned = $project->sprints()->firstOrFail();
        $started = $project->sprints()->create(['number' => 1, 'status' => 'INICIADA', 'description' => 'Informação interna']);
        $closed = $project->sprints()->create(['number' => 2, 'status' => 'FINALIZADA']);
        $creator = $this->createUserWithPermission('projects.view');
        $creator->role->permissions()->attach(Permission::query()->where('slug', 'tasks.create')->value('id'));
        $creator->unsetRelation('role');
        $this->actingAs($creator, 'sanctum');
        $this->getJson("/api/v1/projects/{$project->id}/sprints")->assertForbidden();
        $this->getJson("/api/v1/projects/{$project->id}/task-sprints")->assertOk()->assertExactJson(['data' => [
            ['id' => $planned->id, 'number' => 0, 'name' => 'Sprint-0', 'status' => 'PLANEJAMENTO'],
            ['id' => $started->id, 'number' => 1, 'name' => 'Sprint-1', 'status' => 'INICIADA'],
        ]])->assertJsonMissing(['id' => $closed->id]);
        $this->postJson('/api/v1/tasks', ['project_id' => $project->id, 'sprint_id' => $started->id, 'title' => 'Nova tarefa'])->assertCreated();
        $other = $this->createProject(['name' => 'Sem acesso']);
        $this->getJson("/api/v1/projects/{$other->id}/task-sprints")->assertNotFound();
        $viewer = $this->createUserWithPermission('projects.view');
        $this->actingAs($viewer, 'sanctum')->getJson("/api/v1/projects/{$project->id}/task-sprints")->assertForbidden();
    }

    public function test_finishing_sprint_requires_tasks_completed_or_moved(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $first = $project->sprints()->firstOrFail();
        $first->update(['status' => 'INICIADA', 'starts_on' => '2026-01-01', 'ends_on' => '2026-01-15']);
        $second = $project->sprints()->create(['number' => 1, 'status' => 'PLANEJAMENTO', 'starts_on' => '2026-01-16', 'ends_on' => '2026-01-30']);
        $task = $this->createTask($project);
        $this->actingAs($admin, 'sanctum');
        $this->patchJson("/api/v1/projects/{$project->id}/sprints/{$first->id}/status", ['status' => 'FINALIZADA'])->assertUnprocessable();
        $this->patchJson("/api/v1/tasks/{$task->id}", ['sprint_id' => $second->id])->assertOk()->assertJsonPath('data.sprint.name', 'Sprint-1');
        $this->patchJson("/api/v1/projects/{$project->id}/sprints/{$first->id}/status", ['status' => 'FINALIZADA'])->assertOk();
        $this->postJson('/api/v1/tasks', ['project_id' => $project->id, 'sprint_id' => $first->id, 'title' => 'Tarefa'])->assertUnprocessable()->assertJsonValidationErrors('sprint_id');
        $this->patchJson("/api/v1/projects/{$project->id}/sprints/{$second->id}/status", ['status' => 'INICIADA'])->assertOk();
    }

    public function test_task_sprint_must_belong_to_same_project_and_sprint_management_requires_permission(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $other = $this->createProject(['name' => 'Outro projeto']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/tasks', [
            'project_id' => $project->id, 'sprint_id' => $other->sprints()->value('id'), 'title' => 'Tarefa',
        ])->assertUnprocessable()->assertJsonValidationErrors('sprint_id');
        $viewer = $this->createUserWithPermission('projects.view');
        $this->actingAs($viewer, 'sanctum')->postJson("/api/v1/projects/{$project->id}/sprints", [
            'starts_on' => '2026-01-01', 'ends_on' => '2026-01-15',
        ])->assertForbidden();
    }

    public function test_task_kanban_can_filter_by_sprint_and_closed_sprint_cannot_be_reopened(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $first = $project->sprints()->firstOrFail();
        $second = $project->sprints()->create(['number' => 1, 'status' => 'PLANEJAMENTO']);
        $completedStage = TaskWorkflowStage::query()->whereHas('finalStatus', fn ($query) => $query->where('slug', Status::TASK_COMPLETED))->firstOrFail();
        $completed = $this->createTask($project, ['sprint_id' => $first->id, 'current_workflow_stage_id' => $completedStage->id, 'status_id' => $this->taskStatus(Status::TASK_COMPLETED)->id]);
        $other = $this->createTask($project, ['sprint_id' => $second->id]);
        $first->update(['status' => 'INICIADA', 'starts_on' => '2026-01-01', 'ends_on' => '2026-01-15']);
        $this->actingAs($admin, 'sanctum');
        $response = $this->getJson("/api/v1/projects/{$project->id}/tasks/kanban?sprint_id={$first->id}")->assertOk();
        $ids = collect($response->json('data.stages'))->flatMap(fn ($stage) => collect($stage['tasks'])->pluck('id'));
        $this->assertTrue($ids->contains($completed->id));
        $this->assertFalse($ids->contains($other->id));
        $this->patchJson("/api/v1/projects/{$project->id}/sprints/{$first->id}/status", ['status' => 'FINALIZADA'])->assertOk();
        $initial = TaskWorkflowStage::query()->where('is_initial', true)->firstOrFail();
        $this->postJson("/api/v1/tasks/{$completed->id}/move", ['task_workflow_stage_id' => $initial->id])->assertUnprocessable();
    }

    public function test_task_filter_lists_all_project_sprints_without_sprint_view_permission(): void
    {
        $project = $this->createProject();
        $planned = $project->sprints()->firstOrFail();
        $finished = $project->sprints()->create(['number' => 1, 'status' => 'FINALIZADA', 'description' => 'Descrição interna']);
        $other = $this->createProject(['name' => 'Outro projeto']);
        $viewer = $this->createUserWithPermission('tasks.view');

        $response = $this->actingAs($viewer, 'sanctum')->getJson("/api/v1/projects/{$project->id}/tasks/kanban")->assertOk();
        $this->assertSame([
            ['id' => $planned->id, 'name' => 'Sprint-0'],
            ['id' => $finished->id, 'name' => 'Sprint-1'],
        ], $response->json('data.sprint_filter_options'));
        $this->getJson("/api/v1/projects/{$project->id}/sprints")->assertForbidden();
        $this->assertNotContains($other->sprints()->value('id'), array_column($response->json('data.sprint_filter_options'), 'id'));
    }

    public function test_task_kanban_returns_started_sprint_without_sprint_view_permission(): void
    {
        $project = $this->createProject();
        $planned = $project->sprints()->firstOrFail();
        $started = $project->sprints()->create(['number' => 1, 'status' => 'INICIADA']);
        $viewer = $this->createUserWithPermission('tasks.view');

        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}/tasks/kanban?sprint_id={$planned->id}")
            ->assertOk()->assertJsonPath('data.current_sprint.id', $started->id)
            ->assertJsonPath('data.current_sprint.name', 'Sprint-1');
        $started->update(['status' => 'FINALIZADA']);
        $this->getJson("/api/v1/projects/{$project->id}/tasks/kanban")
            ->assertOk()->assertJsonPath('data.current_sprint', null);
    }

    public function test_task_can_be_created_for_project_without_process_stage(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject(['current_process_stage_id' => null]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/tasks', ['project_id' => $project->id, 'sprint_id' => $project->sprints()->value('id'), 'title' => 'Nova tarefa'])
            ->assertCreated()->assertJsonPath('data.process_stage', null);
    }

    public function test_task_kanban_includes_all_project_tasks_across_legacy_stages_and_iterations(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject(['iteration_number' => 2]);
        $otherStage = ProcessStage::query()->where('id', '!=', $project->current_process_stage_id)->firstOrFail();
        $old = $this->createTask($project, ['title' => 'Tarefa anterior', 'iteration_number' => 1, 'process_stage_id' => $otherStage->id]);
        $current = $this->createTask($project, ['title' => 'Tarefa atual']);
        $otherProject = $this->createProject(['name' => 'Outro projeto']);
        $other = $this->createTask($otherProject, ['title' => 'Outro projeto']);

        $response = $this->actingAs($admin, 'sanctum')->getJson("/api/v1/projects/{$project->id}/tasks/kanban")->assertOk();
        $ids = collect($response->json('data.stages'))->flatMap(fn ($stage) => collect($stage['tasks'])->pluck('id'));
        $this->assertTrue($ids->contains($old->id));
        $this->assertTrue($ids->contains($current->id));
        $this->assertFalse($ids->contains($other->id));
    }

    public function test_tasks_and_collaborators_tables_have_expected_columns_constraints_and_relationships(): void
    {
        $this->assertTrue(Schema::hasTable('tasks'));
        $this->assertTrue(Schema::hasTable('task_collaborators'));

        foreach ([
            'id', 'task_code', 'project_id', 'process_stage_id', 'iteration_number', 'current_workflow_stage_id',
            'status_id', 'responsible_user_id', 'title', 'description', 'opened_at', 'started_at', 'completed_at',
            'due_date', 'created_by_user_id', 'created_at', 'updated_at', 'deleted_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('tasks', $column), "Coluna tasks.{$column} nao encontrada.");
        }

        foreach (['id', 'task_id', 'user_id', 'added_by_user_id', 'added_at', 'created_at'] as $column) {
            $this->assertTrue(Schema::hasColumn('task_collaborators', $column), "Coluna task_collaborators.{$column} nao encontrada.");
        }
    }

    public function test_task_can_be_created_in_project_current_stage_iteration_initial_workflow_and_open_status(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject(['iteration_number' => 2]);
        $responsible = $this->createUser('desenvolvedor', ['email' => 'responsavel@example.com']);
        $collaborator = $this->createUser('desenvolvedor', ['email' => 'colaborador@example.com']);
        $initialStage = TaskWorkflowStage::query()->where('is_initial', true)->firstOrFail();
        $openStatus = $this->taskStatus(Status::TASK_OPEN);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/tasks', [
                'project_id' => $project->id,
                'sprint_id' => $project->sprints()->value('id'),
                'title' => 'Implementar endpoint',
                'description' => 'Criar endpoint de tarefas.',
                'responsible_user_id' => $responsible->id,
                'collaborator_user_ids' => [$collaborator->id],
            ])
            ->assertCreated()
            ->assertJsonPath('data.task_code', 'TASK-000001')
            ->assertJsonPath('data.project.id', $project->id)
            ->assertJsonPath('data.iteration_number', 2)
            ->assertJsonPath('data.process_stage', null)
            ->assertJsonPath('data.workflow_stage.id', $initialStage->id)
            ->assertJsonPath('data.status.slug', Status::TASK_OPEN)
            ->assertJsonPath('data.responsible.id', $responsible->id)
            ->assertJsonPath('data.collaborators.0.id', $collaborator->id)
            ->assertJsonPath('data.started_at', null)
            ->assertJsonPath('data.completed_at', null);

        $task = Task::query()->firstOrFail();
        $this->assertSame($openStatus->id, $task->status_id);
        $this->assertNotNull($task->opened_at);
        $this->assertNull($task->started_at);
        $this->assertNull($task->completed_at);
        $this->assertDatabaseHas('audit_logs', ['operation' => 'CREATE', 'entity_type' => 'TASK', 'entity_id' => $task->id]);
    }

    public function test_task_code_generation_uses_counter_sequence_format_and_existing_counter_state(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();

        DB::table('task_code_counters')->where('name', 'tasks')->update(['value' => 99]);
        $this->createTask($project, ['task_code' => 'TASK-000099', 'title' => 'Codigo existente']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/tasks', ['project_id' => $project->id, 'sprint_id' => $project->sprints()->value('id'), 'title' => 'Primeira via API'])
            ->assertCreated()
            ->assertJsonPath('data.task_code', 'TASK-000100');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/tasks', ['project_id' => $project->id, 'sprint_id' => $project->sprints()->value('id'), 'title' => 'Segunda via API'])
            ->assertCreated()
            ->assertJsonPath('data.task_code', 'TASK-000101');

        $this->assertSame(101, (int) DB::table('task_code_counters')->where('name', 'tasks')->value('value'));
        $this->assertSame(3, Task::query()->distinct('task_code')->count('task_code'));
    }
    public function test_task_creation_rejects_controlled_fields_invalid_project_missing_initial_stage_and_inactive_assignees(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $inactiveProject = $this->createProject(['status_id' => $this->projectStatusId(Status::PROJECT_INACTIVE), 'name' => 'Projeto Inativo']);
        $inactiveUser = $this->createUser('desenvolvedor', ['is_active' => false]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/tasks', [
                'project_id' => $project->id,
                'title' => 'Payload malicioso',
                'process_stage_id' => ProcessStage::query()->where('id', '!=', $project->current_process_stage_id)->value('id'),
                'iteration_number' => 99,
                'current_workflow_stage_id' => TaskWorkflowStage::query()->where('is_final', true)->value('id'),
                'status_id' => $this->taskStatus(Status::TASK_COMPLETED)->id,
                'opened_at' => now()->subDay()->toISOString(),
                'due_date' => now()->addDay()->toDateString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['process_stage_id', 'iteration_number', 'current_workflow_stage_id', 'status_id', 'opened_at', 'due_date']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/tasks', ['project_id' => $inactiveProject->id, 'sprint_id' => $inactiveProject->sprints()->value('id'), 'title' => 'Nao permite'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('project_id');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/tasks', ['project_id' => 999999, 'sprint_id' => $project->sprints()->value('id'), 'title' => 'Invalida'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('project_id');

        TaskWorkflowStage::query()->where('is_initial', true)->update(['is_active' => false, 'is_initial' => false]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/tasks', ['project_id' => $project->id, 'sprint_id' => $project->sprints()->value('id'), 'title' => 'Sem raia'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_workflow_stage_id');

        TaskWorkflowStage::query()->where('name', 'Aberta')->update(['is_active' => true, 'is_initial' => true]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/tasks', [
                'project_id' => $project->id,
                'title' => 'Usuario inativo',
                'sprint_id' => $project->sprints()->value('id'),
                'responsible_user_id' => $inactiveUser->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('responsible_user_id');
    }

    public function test_task_update_soft_delete_listing_filters_and_kanban_are_available(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $task = $this->createTask($project, ['title' => 'Criar tela']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/tasks/{$task->id}", [
                'title' => 'Criar tela de tarefas',
                'description' => 'Descricao atualizada.',
                'status_id' => $this->taskStatus(Status::TASK_COMPLETED)->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status_id');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/tasks/{$task->id}", ['title' => 'Criar tela de tarefas', 'description' => 'Descricao atualizada.'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Criar tela de tarefas');

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/tasks?project_id={$project->id}&iteration_number={$project->iteration_number}&process_stage_id={$project->current_process_stage_id}&status=ABERTA&search=tela")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}/tasks/kanban")
            ->assertOk()
            ->assertJsonPath('data.project.id', $project->id)
            ->assertJsonPath('data.stages.0.tasks.0.id', $task->id);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/tasks/{$task->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
        $this->assertDatabaseHas('audit_logs', ['operation' => 'DELETE', 'entity_type' => 'TASK', 'entity_id' => $task->id]);
    }

    public function test_task_movement_sets_started_completed_statuses_cancel_and_reopen_correctly(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $task = $this->createTask($project);
        $development = TaskWorkflowStage::query()->where('name', 'Desenvolvimento')->firstOrFail();
        $test = TaskWorkflowStage::query()->where('name', 'Teste')->firstOrFail();
        $completed = TaskWorkflowStage::query()->where('is_final', true)->whereHas('finalStatus', fn ($q) => $q->where('slug', Status::TASK_COMPLETED))->firstOrFail();
        $canceled = TaskWorkflowStage::query()->create([
            'name' => 'Cancelada',
            'sort_order' => 99,
            'is_active' => true,
            'is_initial' => false,
            'is_final' => true,
            'final_status_id' => $this->taskStatus(Status::TASK_CANCELED)->id,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/move", ['task_workflow_stage_id' => $development->id])
            ->assertOk()
            ->assertJsonPath('data.workflow_stage.id', $development->id)
            ->assertJsonPath('data.status.slug', Status::TASK_IN_PROGRESS);

        $startedAt = $task->refresh()->started_at?->toISOString();
        $this->assertNotNull($startedAt);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/move", ['task_workflow_stage_id' => $test->id])
            ->assertOk()
            ->assertJsonPath('data.status.slug', Status::TASK_IN_PROGRESS);

        $this->assertSame($startedAt, $task->refresh()->started_at?->toISOString());

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/move", ['task_workflow_stage_id' => $completed->id])
            ->assertOk()
            ->assertJsonPath('data.status.slug', Status::TASK_COMPLETED);

        $this->assertNotNull($task->refresh()->completed_at);
        $this->assertDatabaseHas('audit_logs', ['operation' => 'COMPLETE', 'entity_type' => 'TASK', 'entity_id' => $task->id]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/move", ['task_workflow_stage_id' => $development->id])
            ->assertOk()
            ->assertJsonPath('data.status.slug', Status::TASK_IN_PROGRESS)
            ->assertJsonPath('data.completed_at', null);

        $this->assertSame($startedAt, $task->refresh()->started_at?->toISOString());
        $this->assertDatabaseHas('audit_logs', ['operation' => 'REOPEN', 'entity_type' => 'TASK', 'entity_id' => $task->id]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/move", ['task_workflow_stage_id' => $canceled->id])
            ->assertOk()
            ->assertJsonPath('data.status.slug', Status::TASK_CANCELED);

        $this->assertDatabaseHas('audit_logs', ['operation' => 'CANCEL', 'entity_type' => 'TASK', 'entity_id' => $task->id]);
    }

    public function test_task_move_rejects_inactive_same_and_requires_permission(): void
    {
        $admin = $this->createUser('administrador-geral');
        $viewer = $this->createUserWithPermission('tasks.view');
        $project = $this->createProject();
        $project->participants()->attach($viewer->id);
        $task = $this->createTask($project);
        $inactive = TaskWorkflowStage::query()->where('name', 'Teste')->firstOrFail();
        $inactive->update(['is_active' => false]);

        $this->postJson("/api/v1/tasks/{$task->id}/move", ['task_workflow_stage_id' => $inactive->id])->assertUnauthorized();

        $this->actingAs($viewer, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/move", ['task_workflow_stage_id' => $inactive->id])
            ->assertForbidden();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/move", ['task_workflow_stage_id' => $task->current_workflow_stage_id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_workflow_stage_id');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/move", ['task_workflow_stage_id' => $inactive->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_workflow_stage_id');
    }

    public function test_task_assignment_rules_and_audit_are_enforced(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $task = $this->createTask($project);
        $user = $this->createUser('desenvolvedor', ['email' => 'dev1@example.com']);
        $other = $this->createUser('desenvolvedor', ['email' => 'dev2@example.com']);
        $inactive = $this->createUser('desenvolvedor', ['email' => 'inactive@example.com', 'is_active' => false]);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/tasks/{$task->id}/responsible", ['responsible_user_id' => $user->id])
            ->assertOk()
            ->assertJsonPath('data.responsible.id', $user->id);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/collaborators", ['user_id' => $user->id])
            ->assertOk()
            ->assertJsonPath('data.responsible', null)
            ->assertJsonPath('data.collaborators.0.id', $user->id);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/collaborators", ['user_id' => $user->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/tasks/{$task->id}/responsible", ['responsible_user_id' => $user->id])
            ->assertOk()
            ->assertJsonPath('data.responsible.id', $user->id)
            ->assertJsonCount(0, 'data.collaborators');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/collaborators", ['user_id' => $inactive->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/collaborators", ['user_id' => $other->id])
            ->assertOk()
            ->assertJsonPath('data.collaborators.0.id', $other->id);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/tasks/{$task->id}/collaborators/{$other->id}")
            ->assertOk()
            ->assertJsonCount(0, 'data.collaborators');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/tasks/{$task->id}/responsible")
            ->assertOk()
            ->assertJsonPath('data.responsible', null);

        foreach (['ASSIGN_RESPONSIBLE', 'REMOVE_RESPONSIBLE', 'ADD_COLLABORATOR', 'REMOVE_COLLABORATOR'] as $operation) {
            $this->assertDatabaseHas('audit_logs', ['operation' => $operation, 'entity_type' => 'TASK', 'entity_id' => $task->id]);
        }
    }

    public function test_task_permissions_are_enforced_by_route(): void
    {
        $project = $this->createProject();
        $task = $this->createTask($project);
        $targetStage = TaskWorkflowStage::query()->where('name', 'Desenvolvimento')->firstOrFail();
        $user = $this->createUser('desenvolvedor');

        $this->actingAs($this->createUserWithPermission('tasks.view'), 'sanctum')->getJson('/api/v1/tasks')->assertOk();
        $this->actingAs($this->createUserWithPermission('tasks.create'), 'sanctum')->postJson('/api/v1/tasks', ['project_id' => $project->id, 'sprint_id' => $project->sprints()->value('id'), 'title' => 'Nova'])->assertCreated();
        $this->actingAs($this->createUserWithPermission('tasks.update'), 'sanctum')->patchJson("/api/v1/tasks/{$task->id}", ['title' => 'Atualizada'])->assertOk();
        $this->actingAs($this->createUserWithPermission('tasks.move'), 'sanctum')->postJson("/api/v1/tasks/{$task->id}/move", ['task_workflow_stage_id' => $targetStage->id])->assertOk();
        $this->actingAs($this->createUserWithPermission('tasks.assign'), 'sanctum')->putJson("/api/v1/tasks/{$task->id}/responsible", ['responsible_user_id' => $user->id])->assertOk();
        $this->actingAs($this->createUserWithPermission('tasks.delete'), 'sanctum')->deleteJson("/api/v1/tasks/{$task->id}")->assertNoContent();
    }

    public function test_operational_flow_connects_client_project_task_attachment_and_dashboard(): void
    {
        config(['attachments.disk' => 'local']);
        Storage::fake('local');

        $admin = $this->createUser('administrador-geral');
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertOk()->json('token');
        $this->withToken($token);

        $clientId = $this->postJson('/api/v1/clients', [
            'company_name' => 'Cliente integrado',
            'document_type' => 'CPF',
            'document_number' => '529.982.247-25',
            'email' => 'cliente-integrado@example.com',
        ])->assertCreated()->json('data.id');

        $project = $this->postJson('/api/v1/projects', [
            'name' => 'Projeto integrado',
            'client_id' => $clientId,
        ])->assertCreated()->assertJsonPath('data.iteration_number', 1)->json('data');
        $projectId = $project['id'];
        $sprintId = $this->postJson("/api/v1/projects/{$projectId}/sprints", ['starts_on' => '2026-01-01', 'ends_on' => '2026-01-15'])->assertCreated()->json('data.id');

        $taskId = $this->postJson('/api/v1/tasks', [
            'project_id' => $projectId,
            'sprint_id' => $sprintId,
            'title' => 'Tarefa integrada',
        ])->assertCreated()->assertJsonPath('data.iteration_number', 1)->json('data.id');
        $subtaskId = $this->postJson("/api/v1/tasks/{$taskId}/subtasks", [
            'title' => 'Subtarefa integrada',
        ])->assertCreated()->json('data.id');
        $this->postJson("/api/v1/subtasks/{$subtaskId}/complete")->assertOk();

        $file = UploadedFile::fake()->createWithContent('requisitos.pdf', '%PDF-1.4 conteudo');
        $attachmentId = $this->post("/api/v1/tasks/{$taskId}/attachments", ['file' => $file])
            ->assertCreated()->assertJsonMissingPath('data.path')->json('data.id');
        $this->get("/api/v1/attachments/{$attachmentId}/download")->assertDownload('requisitos.pdf');


        $finalStage = TaskWorkflowStage::query()
            ->whereHas('finalStatus', fn ($query) => $query->where('slug', Status::TASK_COMPLETED))
            ->firstOrFail();
        $this->postJson("/api/v1/tasks/{$taskId}/move", ['task_workflow_stage_id' => $finalStage->id])
            ->assertOk()->assertJsonPath('data.status.slug', Status::TASK_COMPLETED);

        $this->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.clients.active', 1)
            ->assertJsonPath('data.projects.active', 1)
            ->assertJsonPath('data.tasks.completed', 1);
        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'CREATE',
            'entity_type' => 'TASK',
            'entity_id' => $taskId,
            'user_id' => $admin->id,
        ]);
    }

    private function createTask(Project $project, array $attributes = []): Task
    {
        $initialStage = TaskWorkflowStage::query()->where('is_initial', true)->firstOrFail();

        return Task::query()->create(array_merge([
            'task_code' => 'TASK-'.fake()->unique()->numerify('######'),
            'project_id' => $project->id,
            'sprint_id' => $project->sprints()->value('id'),
            'process_stage_id' => $project->current_process_stage_id,
            'iteration_number' => $project->iteration_number,
            'current_workflow_stage_id' => $initialStage->id,
            'status_id' => $this->taskStatus(Status::TASK_OPEN)->id,
            'responsible_user_id' => null,
            'title' => 'Tarefa existente',
            'description' => 'Descricao.',
            'opened_at' => now(),
            'due_date' => null,
            'started_at' => null,
            'completed_at' => null,
            'created_by_user_id' => null,
        ], $attributes))->load(['project', 'processStage', 'workflowStage.finalStatus', 'status', 'responsible', 'collaborators']);
    }

    private function createProject(array $attributes = []): Project
    {
        $project = Project::query()->create(array_merge([
            'client_id' => $this->createClient()->id,
            'status_id' => $this->projectStatusId(Status::PROJECT_ACTIVE),
            'current_process_stage_id' => ProcessStage::query()->orderBy('sort_order')->orderBy('id')->value('id'),
            'iteration_number' => 1,
            'name' => 'Projeto Existente',
            'description' => 'Descricao.',
        ], $attributes))->load(['status', 'currentProcessStage']);
        $project->sprints()->create(['number' => 0, 'status' => 'PLANEJAMENTO']);
        return $project;
    }

    private function createClient(array $attributes = []): Client
    {
        return Client::query()->create(array_merge([
            'status_id' => Status::query()->where('entity_type', Status::CLIENT)->where('slug', Status::CLIENT_ACTIVE)->value('id'),
            'company_name' => fake()->unique()->company(),
            'document_type' => 'CPF',
            'document_number' => (string) fake()->unique()->numerify('###########'),
            'email' => fake()->unique()->safeEmail(),
            'registered_at' => now(),
        ], $attributes));
    }

    private function createUser(string $roleSlug, array $attributes = []): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::query()->create(array_merge([
            'role_id' => $role->id,
            'name' => 'Usuario Teste',
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'is_active' => true,
            'must_change_password' => false,
        ], $attributes));
    }

    private function createUserWithPermission(string $permissionSlug): User
    {
        $role = Role::query()->create([
            'name' => "Perfil {$permissionSlug}",
            'slug' => str_replace('.', '-', $permissionSlug).'-'.fake()->unique()->numberBetween(1000, 9999),
            'is_active' => true,
        ]);

        $permission = Permission::query()->where('slug', $permissionSlug)->firstOrFail();
        $role->permissions()->sync([$permission->id]);

        $user = $this->createUser($role->slug);
        foreach (Project::withoutGlobalScopes()->get() as $project) {
            $project->participants()->syncWithoutDetaching([$user->id]);
        }
        return $user;
    }

    private function projectStatusId(string $slug): int
    {
        return (int) Status::query()->where('entity_type', Status::PROJECT)->where('slug', $slug)->value('id');
    }

    private function taskStatus(string $slug): Status
    {
        return Status::query()->where('entity_type', Status::TASK)->where('slug', $slug)->firstOrFail();
    }
}



