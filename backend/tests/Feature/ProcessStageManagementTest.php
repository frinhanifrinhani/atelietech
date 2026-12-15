<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\ProcessStage;
use App\Models\Project;
use App\Models\Status;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ProcessStageSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProcessStageManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            StatusSeeder::class,
            ProcessStageSeeder::class,
        ]);
    }

    public function test_process_stages_table_has_expected_columns_defaults_and_sort_order_is_not_unique(): void
    {
        $this->assertTrue(Schema::hasTable('process_stages'));
        foreach ([
            'id',
            'name',
            'description',
            'sort_order',
            'is_active',
            'require_completed_tasks',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('process_stages', $column), "Coluna {$column} nao encontrada.");
        }

        $first = ProcessStage::query()->create([
            'name' => 'Duplicada A',
            'sort_order' => 99,
        ]);
        $second = ProcessStage::query()->create([
            'name' => 'Duplicada B',
            'sort_order' => 99,
        ]);

        $first->refresh();

        $this->assertTrue($first->is_active);
        $this->assertFalse($first->require_completed_tasks);
        $this->assertSame($first->sort_order, $second->sort_order);
    }

    public function test_process_stage_seeder_creates_initial_stages_in_order_and_is_idempotent(): void
    {
        $expected = [
            'Planejamento',
            'Diagnóstico',
            'Design',
            'Implementação',
            'Implantação',
            'Evolução',
            'Manutenção',
        ];

        $this->assertSame($expected, ProcessStage::query()->orderBy('sort_order')->orderBy('id')->pluck('name')->all());
        $this->assertSame(7, ProcessStage::query()->count());

        $this->seed(ProcessStageSeeder::class);

        $this->assertSame(7, ProcessStage::query()->count());
        $this->assertSame($expected, ProcessStage::query()->orderBy('sort_order')->orderBy('id')->pluck('name')->all());
        $this->assertTrue(ProcessStage::query()->where('is_active', true)->count() === 7);
        $this->assertTrue(ProcessStage::query()->where('require_completed_tasks', true)->count() === 0);
    }

    public function test_user_with_view_permission_can_list_and_filter_process_stages(): void
    {
        $admin = $this->createUser('administrador-geral');
        ProcessStage::query()->where('name', 'Design')->update(['is_active' => false]);

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/process-stages')
            ->assertOk()
            ->assertJsonCount(7, 'data')
            ->assertJsonPath('data.0.name', 'Planejamento');

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/process-stages?is_active=false')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Design');
    }

    public function test_process_stage_can_be_created_with_automatic_sort_order_and_audit(): void
    {
        $admin = $this->createUser('administrador-geral');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/process-stages', [
                'name' => 'Homologação',
                'description' => 'Etapa destinada à homologação do sistema.',
                'require_completed_tasks' => true,
                'sort_order' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort_order');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/process-stages', [
                'name' => 'Homologação',
                'description' => 'Etapa destinada à homologação do sistema.',
                'require_completed_tasks' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.sort_order', 8)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.require_completed_tasks', true);

        $stage = ProcessStage::query()->where('name', 'Homologação')->firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'CREATE',
            'entity_type' => 'PROCESS_STAGE',
            'entity_id' => $stage->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_process_stage_validation_and_authorization_rules_are_enforced(): void
    {
        $developer = $this->createUser('desenvolvedor');
        $admin = $this->createUser('administrador-geral');
        $stage = ProcessStage::query()->firstOrFail();

        $this->getJson('/api/v1/process-stages')->assertUnauthorized();

        $this
            ->actingAs($developer, 'sanctum')
            ->getJson('/api/v1/process-stages')
            ->assertForbidden();

        $this
            ->actingAs($developer, 'sanctum')
            ->postJson('/api/v1/process-stages', ['name' => 'Sem Permissao'])
            ->assertForbidden();

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/process-stages', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/process-stages', ['name' => $stage->name])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_process_stage_can_be_updated_without_reordering_and_generates_audit(): void
    {
        $admin = $this->createUser('administrador-geral');
        $stage = ProcessStage::query()->where('name', 'Design')->firstOrFail();

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/process-stages/{$stage->id}", [
                'name' => 'Design de Solução',
                'description' => 'Nova descricao.',
                'require_completed_tasks' => true,
                'sort_order' => 1,
                'is_active' => false,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort_order', 'is_active']);

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/process-stages/{$stage->id}", [
                'name' => 'Design de Solução',
                'description' => 'Nova descricao.',
                'require_completed_tasks' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Design de Solução')
            ->assertJsonPath('data.sort_order', 3)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.require_completed_tasks', true);

        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'UPDATE',
            'entity_type' => 'PROCESS_STAGE',
            'entity_id' => $stage->id,
        ]);
    }

    public function test_process_stages_can_be_reordered_transactionally_with_recalculated_sort_order(): void
    {
        $admin = $this->createUser('administrador-geral');
        $ids = ProcessStage::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $reversed = array_reverse($ids);

        $this
            ->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/process-stages/reorder', ['stages' => $reversed])
            ->assertOk()
            ->assertJsonPath('data.0.id', $reversed[0])
            ->assertJsonPath('data.0.sort_order', 1)
            ->assertJsonPath('data.6.sort_order', 7);

        $this->assertSame($reversed, ProcessStage::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->all());
        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'REORDER',
            'entity_type' => 'PROCESS_STAGE',
            'entity_id' => null,
        ]);
    }

    public function test_process_stage_reorder_rejects_duplicate_invalid_and_partial_payloads(): void
    {
        $admin = $this->createUser('administrador-geral');
        $ids = ProcessStage::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();

        $this
            ->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/process-stages/reorder', ['stages' => [$ids[0], $ids[0]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stages.1');

        $this
            ->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/process-stages/reorder', ['stages' => [$ids[0], 999999]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stages.1');

        $this
            ->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/process-stages/reorder', ['stages' => array_slice($ids, 0, 3)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stages');
    }

    public function test_process_stage_can_be_inactivated_and_reactivated(): void
    {
        $admin = $this->createUser('administrador-geral');
        $stage = ProcessStage::query()->where('name', 'Diagnóstico')->firstOrFail();

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/process-stages/{$stage->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/process-stages/{$stage->id}/status", ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->assertSame(1, AuditLog::query()->where('entity_type', 'PROCESS_STAGE')->where('operation', 'INACTIVATE')->count());
        $this->assertSame(1, AuditLog::query()->where('entity_type', 'PROCESS_STAGE')->where('operation', 'ACTIVATE')->count());
    }

    public function test_process_stage_inactivation_is_blocked_when_active_project_is_positioned_there(): void
    {
        $admin = $this->createUser('administrador-geral');
        $stage = ProcessStage::query()->where('name', 'Planejamento')->firstOrFail();
        $nextStage = ProcessStage::query()->where('name', 'Diagnóstico')->firstOrFail();
        $project = Project::query()->create([
            'client_id' => \App\Models\Client::query()->create([
                'status_id' => Status::query()->where('entity_type', 'CLIENT')->where('slug', 'ATIVO')->value('id'),
                'company_name' => fake()->unique()->company(),
                'document_type' => 'CPF',
                'document_number' => (string) fake()->unique()->numerify('###########'),
                'email' => fake()->unique()->safeEmail(),
                'registered_at' => now(),
            ])->id,
            'status_id' => Status::query()->where('entity_type', 'PROJECT')->where('slug', 'ATIVO')->value('id'),
            'current_process_stage_id' => $stage->id,
            'iteration_number' => 1,
            'name' => 'Projeto na etapa',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/process-stages/{$stage->id}/status", ['is_active' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');

        $project->update(['current_process_stage_id' => $nextStage->id]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/process-stages/{$stage->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }
    public function test_each_process_stage_permission_is_enforced_by_route(): void
    {
        $stage = ProcessStage::query()->firstOrFail();

        $this->actingAs($this->createUserWithPermission('process_stages.view'), 'sanctum')
            ->getJson('/api/v1/process-stages')
            ->assertOk();

        $this->actingAs($this->createUserWithPermission('process_stages.create'), 'sanctum')
            ->postJson('/api/v1/process-stages', ['name' => 'Homologação'])
            ->assertCreated();

        $this->actingAs($this->createUserWithPermission('process_stages.update'), 'sanctum')
            ->patchJson("/api/v1/process-stages/{$stage->id}", ['description' => 'Atualizada.'])
            ->assertOk();

        $ids = ProcessStage::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $this->actingAs($this->createUserWithPermission('process_stages.reorder'), 'sanctum')
            ->putJson('/api/v1/process-stages/reorder', ['stages' => $ids])
            ->assertOk();

        $this->actingAs($this->createUserWithPermission('process_stages.inactivate'), 'sanctum')
            ->patchJson("/api/v1/process-stages/{$stage->id}/status", ['is_active' => false])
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
