<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Permission;
use App\Models\ProcessStage;
use App\Models\Project;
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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SubtaskManagementTest extends TestCase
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

    public function test_subtasks_and_collaborators_tables_have_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('subtasks'));
        $this->assertTrue(Schema::hasTable('subtask_collaborators'));

        foreach (['id', 'task_id', 'status_id', 'title', 'description', 'responsible_user_id', 'created_by_user_id', 'completed_at', 'created_at', 'updated_at', 'deleted_at'] as $column) {
            $this->assertTrue(Schema::hasColumn('subtasks', $column), "Coluna subtasks.{$column} nao encontrada.");
        }

        foreach (['id', 'subtask_id', 'user_id', 'added_by_user_id', 'added_at', 'created_at'] as $column) {
            $this->assertTrue(Schema::hasColumn('subtask_collaborators', $column), "Coluna subtask_collaborators.{$column} nao encontrada.");
        }
    }

    public function test_subtask_can_be_created_for_task_with_pending_status_assignees_and_audit(): void
    {
        $admin = $this->createUser('administrador-geral');
        $task = $this->createTask($this->createProject());
        $responsible = $this->createUser('desenvolvedor', ['email' => 'responsavel-sub@example.com']);
        $collaborator = $this->createUser('desenvolvedor', ['email' => 'colaborador-sub@example.com']);
        $task->project->participants()->attach([$responsible->id, $collaborator->id]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/subtasks", [
                'title' => 'Criar migration',
                'description' => 'Tabela de subtarefas.',
                'responsible_user_id' => $responsible->id,
                'collaborator_user_ids' => [$collaborator->id, $responsible->id],
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Criar migration')
            ->assertJsonPath('data.task.id', $task->id)
            ->assertJsonPath('data.status.slug', Status::SUBTASK_PENDING)
            ->assertJsonPath('data.responsible.id', $responsible->id)
            ->assertJsonCount(1, 'data.collaborators')
            ->assertJsonPath('data.collaborators.0.id', $collaborator->id)
            ->assertJsonPath('data.completed_at', null);

        $subtask = Subtask::query()->firstOrFail();
        $this->assertSame($this->subtaskStatus(Status::SUBTASK_PENDING)->id, $subtask->status_id);
        $this->assertSame($admin->id, $subtask->created_by_user_id);
        $this->assertDatabaseHas('audit_logs', ['operation' => 'CREATE', 'entity_type' => 'SUBTASK', 'entity_id' => $subtask->id]);
    }

    public function test_subtask_creation_rejects_controlled_fields_missing_task_soft_deleted_task_and_inactive_user(): void
    {
        $admin = $this->createUser('administrador-geral');
        $task = $this->createTask($this->createProject());
        $inactive = $this->createUser('desenvolvedor', ['is_active' => false]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/subtasks", [
                'title' => 'Payload protegido',
                'task_id' => 999,
                'status_id' => $this->subtaskStatus(Status::SUBTASK_COMPLETED)->id,
                'completed_at' => now()->toISOString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['task_id', 'status_id', 'completed_at']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/tasks/999999/subtasks', ['title' => 'Sem tarefa'])
            ->assertNotFound();

        $task->delete();
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$task->id}/subtasks", ['title' => 'Tarefa removida'])
            ->assertNotFound();

        $activeTask = $this->createTask($this->createProject(), ['task_code' => 'TASK-999998']);
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/tasks/{$activeTask->id}/subtasks", ['title' => 'Usuario inativo', 'responsible_user_id' => $inactive->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('responsible_user_id');
    }

    public function test_subtask_update_status_operations_soft_delete_listing_and_parent_task_are_independent(): void
    {
        $admin = $this->createUser('administrador-geral');
        $task = $this->createTask($this->createProject());
        $subtask = $this->createSubtask($task);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/subtasks/{$subtask->id}", [
                'title' => 'Criar model',
                'description' => 'Descricao atualizada.',
                'status_id' => $this->subtaskStatus(Status::SUBTASK_COMPLETED)->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status_id');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/subtasks/{$subtask->id}", ['title' => 'Criar model', 'description' => 'Descricao atualizada.'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Criar model');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/subtasks/{$subtask->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.status.slug', Status::SUBTASK_COMPLETED);
        $this->assertNotNull($subtask->refresh()->completed_at);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/subtasks/{$subtask->id}/complete")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/subtasks/{$subtask->id}/reopen")
            ->assertOk()
            ->assertJsonPath('data.status.slug', Status::SUBTASK_PENDING)
            ->assertJsonPath('data.completed_at', null);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/subtasks/{$subtask->id}/reopen")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/subtasks/{$subtask->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status.slug', Status::SUBTASK_CANCELED);

        $task->refresh();
        $this->assertNull($task->completed_at);
        $this->assertSame($this->taskStatus(Status::TASK_OPEN)->id, $task->status_id);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/tasks/{$task->id}/subtasks?status=CANCELADA")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/subtasks/{$subtask->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('subtasks', ['id' => $subtask->id]);
        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/tasks/{$task->id}/subtasks")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        foreach (['UPDATE', 'COMPLETE', 'REOPEN', 'CANCEL', 'DELETE'] as $operation) {
            $this->assertDatabaseHas('audit_logs', ['operation' => $operation, 'entity_type' => 'SUBTASK', 'entity_id' => $subtask->id]);
        }
    }

    public function test_subtask_assignment_rules_and_audit_are_enforced(): void
    {
        $admin = $this->createUser('administrador-geral');
        $subtask = $this->createSubtask($this->createTask($this->createProject()));
        $user = $this->createUser('desenvolvedor', ['email' => 'sub-dev1@example.com']);
        $other = $this->createUser('desenvolvedor', ['email' => 'sub-dev2@example.com']);
        $inactive = $this->createUser('desenvolvedor', ['email' => 'sub-inactive@example.com', 'is_active' => false]);
        $subtask->task->project->participants()->attach([$user->id, $other->id]);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/subtasks/{$subtask->id}/responsible", ['responsible_user_id' => $user->id])
            ->assertOk()
            ->assertJsonPath('data.responsible.id', $user->id);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/subtasks/{$subtask->id}/collaborators", ['user_id' => $user->id])
            ->assertOk()
            ->assertJsonPath('data.responsible', null)
            ->assertJsonPath('data.collaborators.0.id', $user->id);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/subtasks/{$subtask->id}/collaborators", ['user_id' => $user->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/subtasks/{$subtask->id}/responsible", ['responsible_user_id' => $user->id])
            ->assertOk()
            ->assertJsonPath('data.responsible.id', $user->id)
            ->assertJsonCount(0, 'data.collaborators');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/subtasks/{$subtask->id}/collaborators", ['user_id' => $inactive->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/subtasks/{$subtask->id}/collaborators", ['user_id' => $other->id])
            ->assertOk()
            ->assertJsonPath('data.collaborators.0.id', $other->id);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/subtasks/{$subtask->id}/collaborators/{$other->id}")
            ->assertOk()
            ->assertJsonCount(0, 'data.collaborators');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/subtasks/{$subtask->id}/responsible")
            ->assertOk()
            ->assertJsonPath('data.responsible', null);

        foreach (['ASSIGN_RESPONSIBLE', 'REMOVE_RESPONSIBLE', 'ADD_COLLABORATOR', 'REMOVE_COLLABORATOR'] as $operation) {
            $this->assertDatabaseHas('audit_logs', ['operation' => $operation, 'entity_type' => 'SUBTASK', 'entity_id' => $subtask->id]);
        }
    }

    public function test_subtask_new_assignments_require_project_participants_and_preserve_existing(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $task = $this->createTask($project);
        $outsider = $this->createUser('desenvolvedor');
        $member = $this->createUser('desenvolvedor');
        $project->participants()->attach($member->id);
        $subtask = $this->createSubtask($task, ['responsible_user_id' => $outsider->id]);
        $this->actingAs($admin, 'sanctum');
        $this->patchJson("/api/v1/subtasks/{$subtask->id}", ['title' => 'Editada'])->assertOk()->assertJsonPath('data.responsible.id', $outsider->id);
        $this->putJson("/api/v1/subtasks/{$subtask->id}/responsible", ['responsible_user_id' => $member->id])->assertOk();
        $this->putJson("/api/v1/subtasks/{$subtask->id}/responsible", ['responsible_user_id' => $outsider->id])->assertUnprocessable();
        $this->postJson("/api/v1/subtasks/{$subtask->id}/collaborators", ['user_id' => $outsider->id])->assertUnprocessable();
    }

    public function test_subtask_permissions_are_enforced_by_route(): void
    {
        $task = $this->createTask($this->createProject());
        $subtask = $this->createSubtask($task);
        $user = $this->createUser('desenvolvedor');
        $task->project->participants()->attach($user->id);

        $this->getJson("/api/v1/tasks/{$task->id}/subtasks")->assertUnauthorized();
        $this->actingAs($this->createUserWithPermission('subtasks.view'), 'sanctum')->getJson("/api/v1/tasks/{$task->id}/subtasks")->assertOk();
        $this->actingAs($this->createUserWithPermission('subtasks.create'), 'sanctum')->postJson("/api/v1/tasks/{$task->id}/subtasks", ['title' => 'Nova'])->assertCreated();
        $this->actingAs($this->createUserWithPermission('subtasks.update'), 'sanctum')->patchJson("/api/v1/subtasks/{$subtask->id}", ['title' => 'Atualizada'])->assertOk();
        $this->actingAs($this->createUserWithPermission('subtasks.update'), 'sanctum')->postJson("/api/v1/subtasks/{$subtask->id}/complete")->assertOk();
        $this->actingAs($this->createUserWithPermission('subtasks.assign'), 'sanctum')->putJson("/api/v1/subtasks/{$subtask->id}/responsible", ['responsible_user_id' => $user->id])->assertOk();
        $this->actingAs($this->createUserWithPermission('subtasks.delete'), 'sanctum')->deleteJson("/api/v1/subtasks/{$subtask->id}")->assertNoContent();
    }

    private function createSubtask(Task $task, array $attributes = []): Subtask
    {
        return Subtask::query()->create(array_merge([
            'task_id' => $task->id,
            'status_id' => $this->subtaskStatus(Status::SUBTASK_PENDING)->id,
            'title' => 'Subtarefa existente',
            'description' => 'Descricao.',
            'responsible_user_id' => null,
            'created_by_user_id' => null,
            'completed_at' => null,
        ], $attributes))->load(['task', 'status', 'responsible', 'collaborators']);
    }

    private function createTask(Project $project, array $attributes = []): Task
    {
        $initialStage = TaskWorkflowStage::query()->where('is_initial', true)->firstOrFail();

        return Task::query()->create(array_merge([
            'task_code' => 'TASK-'.fake()->unique()->numerify('######'),
            'project_id' => $project->id,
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
        ], $attributes));
    }

    private function createProject(array $attributes = []): Project
    {
        return Project::query()->create(array_merge([
            'client_id' => $this->createClient()->id,
            'status_id' => $this->projectStatusId(Status::PROJECT_ACTIVE),
            'current_process_stage_id' => ProcessStage::query()->orderBy('sort_order')->orderBy('id')->value('id'),
            'iteration_number' => 1,
            'name' => 'Projeto Existente',
            'description' => 'Descricao.',
        ], $attributes))->load(['status', 'currentProcessStage']);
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

    private function subtaskStatus(string $slug): Status
    {
        return Status::query()->where('entity_type', Status::SUBTASK)->where('slug', $slug)->firstOrFail();
    }
}
