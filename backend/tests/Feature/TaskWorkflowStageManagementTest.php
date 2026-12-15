<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Status;
use App\Models\TaskWorkflowStage;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StatusSeeder;
use Database\Seeders\TaskWorkflowStageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TaskWorkflowStageManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            StatusSeeder::class,
            TaskWorkflowStageSeeder::class,
        ]);
    }

    public function test_task_workflow_stages_table_has_expected_columns_defaults_and_sort_order_is_not_unique(): void
    {
        $this->assertTrue(Schema::hasTable('task_workflow_stages'));
        foreach ([
            'id',
            'name',
            'description',
            'sort_order',
            'is_active',
            'is_initial',
            'is_final',
            'final_status_id',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('task_workflow_stages', $column), "Coluna {$column} nao encontrada.");
        }

        $first = TaskWorkflowStage::query()->create([
            'name' => 'Duplicada A',
            'sort_order' => 99,
        ]);
        $second = TaskWorkflowStage::query()->create([
            'name' => 'Duplicada B',
            'sort_order' => 99,
        ]);

        $first->refresh();

        $this->assertTrue($first->is_active);
        $this->assertFalse($first->is_initial);
        $this->assertFalse($first->is_final);
        $this->assertNull($first->final_status_id);
        $this->assertSame($first->sort_order, $second->sort_order);
    }

    public function test_task_workflow_stage_seeder_creates_initial_flow_in_order_and_is_idempotent(): void
    {
        $expected = [
            'Aberta',
            'Desenvolvimento',
            'Teste',
            'Concluída',
        ];

        $this->assertSame($expected, TaskWorkflowStage::query()->orderBy('sort_order')->orderBy('id')->pluck('name')->all());
        $this->assertSame(4, TaskWorkflowStage::query()->count());
        $this->assertSame(1, TaskWorkflowStage::query()->where('is_active', true)->where('is_initial', true)->count());

        $completedStatus = Status::query()
            ->where('entity_type', Status::TASK)
            ->where('slug', Status::TASK_COMPLETED)
            ->firstOrFail();
        $completedStage = TaskWorkflowStage::query()->where('name', 'Concluída')->firstOrFail();

        $this->assertTrue($completedStage->is_final);
        $this->assertSame($completedStatus->id, $completedStage->final_status_id);

        $this->seed(TaskWorkflowStageSeeder::class);

        $this->assertSame(4, TaskWorkflowStage::query()->count());
        $this->assertSame($expected, TaskWorkflowStage::query()->orderBy('sort_order')->orderBy('id')->pluck('name')->all());
        $this->assertSame(1, TaskWorkflowStage::query()->where('is_active', true)->where('is_initial', true)->count());
    }

    public function test_user_with_view_permission_can_list_filter_and_get_final_status_options(): void
    {
        $admin = $this->createUser('administrador-geral');
        TaskWorkflowStage::query()->where('name', 'Teste')->update(['is_active' => false]);

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/task-workflow-stages')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.name', 'Aberta')
            ->assertJsonPath('data.3.final_status.slug', Status::TASK_COMPLETED);

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/task-workflow-stages?is_active=false')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Teste');

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/task-workflow-stages/final-statuses')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.entity_type', Status::TASK)
            ->assertJsonPath('data.0.slug', Status::TASK_COMPLETED)
            ->assertJsonPath('data.1.slug', Status::TASK_CANCELED);
    }

    public function test_task_workflow_stage_can_be_created_and_new_initial_replaces_previous_initial(): void
    {
        $admin = $this->createUser('administrador-geral');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/task-workflow-stages', [
                'name' => 'Backlog',
                'description' => 'Entrada refinada antes da abertura.',
                'is_initial' => true,
                'sort_order' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort_order');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/task-workflow-stages', [
                'name' => 'Backlog',
                'description' => 'Entrada refinada antes da abertura.',
                'is_initial' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.sort_order', 5)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.is_initial', true);

        $this->assertDatabaseHas('task_workflow_stages', ['name' => 'Aberta', 'is_initial' => false]);
        $this->assertSame(1, TaskWorkflowStage::query()->where('is_active', true)->where('is_initial', true)->count());
        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'CREATE',
            'entity_type' => 'TASK_WORKFLOW_STAGE',
            'user_id' => $admin->id,
        ]);
    }

    public function test_task_workflow_stage_final_status_validation_rejects_invalid_statuses(): void
    {
        $admin = $this->createUser('administrador-geral');
        $clientStatus = Status::query()->where('entity_type', Status::CLIENT)->where('slug', Status::CLIENT_ACTIVE)->firstOrFail();
        $openTaskStatus = Status::query()->where('entity_type', Status::TASK)->where('slug', Status::TASK_OPEN)->firstOrFail();

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/task-workflow-stages', [
                'name' => 'Cancelada',
                'is_final' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('final_status_id');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/task-workflow-stages', [
                'name' => 'Cancelada',
                'is_final' => true,
                'final_status_id' => $clientStatus->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('final_status_id');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/task-workflow-stages', [
                'name' => 'Cancelada',
                'is_final' => true,
                'final_status_id' => $openTaskStatus->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('final_status_id');
    }

    public function test_multiple_final_stages_are_allowed_with_terminal_task_statuses(): void
    {
        $admin = $this->createUser('administrador-geral');
        $canceledStatus = Status::query()->where('entity_type', Status::TASK)->where('slug', Status::TASK_CANCELED)->firstOrFail();

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/task-workflow-stages', [
                'name' => 'Cancelada',
                'is_final' => true,
                'final_status_id' => $canceledStatus->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_final', true)
            ->assertJsonPath('data.final_status.slug', Status::TASK_CANCELED);

        $this->assertSame(2, TaskWorkflowStage::query()->where('is_final', true)->count());
    }

    public function test_task_workflow_stage_can_be_updated_and_clears_final_status_when_no_longer_final(): void
    {
        $admin = $this->createUser('administrador-geral');
        $stage = TaskWorkflowStage::query()->where('name', 'Teste')->firstOrFail();
        $completedStatus = Status::query()->where('entity_type', Status::TASK)->where('slug', Status::TASK_COMPLETED)->firstOrFail();
        $canceledStatus = Status::query()->where('entity_type', Status::TASK)->where('slug', Status::TASK_CANCELED)->firstOrFail();

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/task-workflow-stages/{$stage->id}", [
                'name' => 'Validação',
                'description' => 'Nova descricao.',
                'is_final' => true,
                'final_status_id' => $completedStatus->id,
                'is_active' => false,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/task-workflow-stages/{$stage->id}", [
                'name' => 'Validação',
                'description' => 'Nova descricao.',
                'is_final' => true,
                'final_status_id' => $completedStatus->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Validação')
            ->assertJsonPath('data.is_final', true)
            ->assertJsonPath('data.final_status.slug', Status::TASK_COMPLETED);

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/task-workflow-stages/{$stage->id}", [
                'is_final' => true,
                'final_status_id' => $canceledStatus->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.final_status.slug', Status::TASK_CANCELED);

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/task-workflow-stages/{$stage->id}", [
                'is_final' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_final', false)
            ->assertJsonPath('data.final_status', null);

        $this->assertDatabaseHas('task_workflow_stages', [
            'id' => $stage->id,
            'is_final' => false,
            'final_status_id' => null,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'UPDATE',
            'entity_type' => 'TASK_WORKFLOW_STAGE',
            'entity_id' => $stage->id,
        ]);
    }

    public function test_initial_stage_cannot_be_final_and_can_be_changed_by_update(): void
    {
        $admin = $this->createUser('administrador-geral');
        $stage = TaskWorkflowStage::query()->where('name', 'Desenvolvimento')->firstOrFail();
        $completedStatus = Status::query()->where('entity_type', Status::TASK)->where('slug', Status::TASK_COMPLETED)->firstOrFail();

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/task-workflow-stages', [
                'name' => 'Impossivel',
                'is_initial' => true,
                'is_final' => true,
                'final_status_id' => $completedStatus->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_initial');

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/task-workflow-stages/{$stage->id}", ['is_initial' => true])
            ->assertOk()
            ->assertJsonPath('data.is_initial', true);

        $this->assertDatabaseHas('task_workflow_stages', ['name' => 'Aberta', 'is_initial' => false]);
        $this->assertSame(1, TaskWorkflowStage::query()->where('is_active', true)->where('is_initial', true)->count());
    }

    public function test_task_workflow_stages_can_be_reordered_transactionally_with_recalculated_sort_order(): void
    {
        $admin = $this->createUser('administrador-geral');
        $ids = TaskWorkflowStage::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $reversed = array_reverse($ids);

        $this
            ->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/task-workflow-stages/reorder', ['stages' => $reversed])
            ->assertOk()
            ->assertJsonPath('data.0.id', $reversed[0])
            ->assertJsonPath('data.0.sort_order', 1)
            ->assertJsonPath('data.3.sort_order', 4);

        $this->assertSame($reversed, TaskWorkflowStage::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->all());
        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'REORDER',
            'entity_type' => 'TASK_WORKFLOW_STAGE',
            'entity_id' => null,
        ]);
    }

    public function test_task_workflow_stage_reorder_rejects_duplicate_invalid_and_partial_payloads(): void
    {
        $admin = $this->createUser('administrador-geral');
        $ids = TaskWorkflowStage::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();

        $this
            ->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/task-workflow-stages/reorder', ['stages' => [$ids[0], $ids[0]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stages.1');

        $this
            ->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/task-workflow-stages/reorder', ['stages' => [$ids[0], 999999]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stages.1');

        $this
            ->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/task-workflow-stages/reorder', ['stages' => array_slice($ids, 0, 2)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stages');
    }

    public function test_task_workflow_stage_can_be_inactivated_and_reactivated_but_initial_cannot_be_inactivated(): void
    {
        $admin = $this->createUser('administrador-geral');
        $initial = TaskWorkflowStage::query()->where('name', 'Aberta')->firstOrFail();
        $stage = TaskWorkflowStage::query()->where('name', 'Desenvolvimento')->firstOrFail();

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/task-workflow-stages/{$initial->id}/status", ['is_active' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/task-workflow-stages/{$stage->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.is_initial', false);

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/task-workflow-stages/{$stage->id}/status", ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->assertSame(1, AuditLog::query()->where('entity_type', 'TASK_WORKFLOW_STAGE')->where('operation', 'INACTIVATE')->count());
        $this->assertSame(1, AuditLog::query()->where('entity_type', 'TASK_WORKFLOW_STAGE')->where('operation', 'ACTIVATE')->count());
    }

    public function test_task_workflow_stage_inactivation_is_blocked_when_non_final_tasks_are_positioned_there(): void
    {
        $admin = $this->createUser('administrador-geral');
        $stage = TaskWorkflowStage::query()->where('name', 'Desenvolvimento')->firstOrFail();
        $project = \App\Models\Project::query()->create([
            'client_id' => \App\Models\Client::query()->create([
                'status_id' => Status::query()->where('entity_type', Status::CLIENT)->where('slug', Status::CLIENT_ACTIVE)->value('id'),
                'company_name' => fake()->unique()->company(),
                'document_type' => 'CPF',
                'document_number' => (string) fake()->unique()->numerify('###########'),
                'email' => fake()->unique()->safeEmail(),
                'registered_at' => now(),
            ])->id,
            'status_id' => Status::query()->where('entity_type', Status::PROJECT)->where('slug', Status::PROJECT_ACTIVE)->value('id'),
            'current_process_stage_id' => \App\Models\ProcessStage::query()->create(['name' => 'Etapa Teste', 'sort_order' => 99])->id,
            'iteration_number' => 1,
            'name' => 'Projeto com tarefa',
        ]);

        $task = Task::query()->create([
            'task_code' => 'TASK-123456',
            'project_id' => $project->id,
            'process_stage_id' => $project->current_process_stage_id,
            'iteration_number' => 1,
            'current_workflow_stage_id' => $stage->id,
            'status_id' => Status::query()->where('entity_type', Status::TASK)->where('slug', Status::TASK_IN_PROGRESS)->value('id'),
            'title' => 'Tarefa na raia',
            'opened_at' => now(),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/task-workflow-stages/{$stage->id}/status", ['is_active' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');

        $task->delete();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/task-workflow-stages/{$stage->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    public function test_each_task_workflow_stage_permission_is_enforced_by_route(): void
    {
        $stage = TaskWorkflowStage::query()->where('name', 'Desenvolvimento')->firstOrFail();

        $this->getJson('/api/v1/task-workflow-stages')->assertUnauthorized();

        $this->actingAs($this->createUser('desenvolvedor'), 'sanctum')
            ->getJson('/api/v1/task-workflow-stages')
            ->assertForbidden();

        $this->actingAs($this->createUserWithPermission('task_workflow_stages.view'), 'sanctum')
            ->getJson('/api/v1/task-workflow-stages')
            ->assertOk();

        $this->actingAs($this->createUserWithPermission('task_workflow_stages.create'), 'sanctum')
            ->postJson('/api/v1/task-workflow-stages', ['name' => 'Homologação'])
            ->assertCreated();

        $this->actingAs($this->createUserWithPermission('task_workflow_stages.update'), 'sanctum')
            ->patchJson("/api/v1/task-workflow-stages/{$stage->id}", ['description' => 'Atualizada.'])
            ->assertOk();

        $ids = TaskWorkflowStage::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $this->actingAs($this->createUserWithPermission('task_workflow_stages.reorder'), 'sanctum')
            ->putJson('/api/v1/task-workflow-stages/reorder', ['stages' => $ids])
            ->assertOk();

        $this->actingAs($this->createUserWithPermission('task_workflow_stages.inactivate'), 'sanctum')
            ->patchJson("/api/v1/task-workflow-stages/{$stage->id}/status", ['is_active' => false])
            ->assertOk();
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

        return User::query()->create([
            'role_id' => $role->id,
            'name' => "Usuario {$permissionSlug}",
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }
}
