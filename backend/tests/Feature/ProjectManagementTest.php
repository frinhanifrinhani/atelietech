<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ProcessStage;
use App\Models\Project;
use App\Models\ProjectStageMovement;
use App\Models\Role;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\ProcessStageSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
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

    public function test_project_can_be_created_with_initial_status_stage_iteration_movement_and_audit(): void
    {
        $admin = $this->createUser('administrador-geral');
        $client = $this->createClient();
        $initialStage = ProcessStage::query()->orderBy('sort_order')->orderBy('id')->firstOrFail();

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/projects', $this->validPayload(['client_id' => $client->id]))
            ->assertCreated()
            ->assertJsonPath('message', 'Projeto cadastrado com sucesso.')
            ->assertJsonPath('data.name', 'Projeto Teste')
            ->assertJsonPath('data.client.id', $client->id)
            ->assertJsonPath('data.status.entity_type', 'PROJECT')
            ->assertJsonPath('data.status.slug', 'ATIVO')
            ->assertJsonPath('data.current_process_stage.id', $initialStage->id)
            ->assertJsonPath('data.iteration_number', 1)
            ->assertJsonMissing(['status_id', 'current_process_stage_id']);

        $project = Project::query()->where('name', 'Projeto Teste')->firstOrFail();

        $this->assertSame('PROJECT', $project->status->entity_type);
        $this->assertSame('ATIVO', $project->status->slug);
        $this->assertSame(1, $project->iteration_number);
        $this->assertSame($initialStage->id, $project->current_process_stage_id);
        $this->assertDatabaseHas('project_stage_movements', [
            'project_id' => $project->id,
            'iteration_number' => 1,
            'from_process_stage_id' => null,
            'to_process_stage_id' => $initialStage->id,
            'moved_by_user_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'CREATE',
            'entity_type' => 'PROJECT',
            'entity_id' => $project->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_project_creation_rejects_required_fields_external_controlled_fields_and_missing_stage(): void
    {
        $admin = $this->createUser('administrador-geral');
        $client = $this->createClient();

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/projects', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['client_id', 'name']);

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/projects', $this->validPayload([
                'client_id' => $client->id,
                'status_id' => $this->projectStatusId('INATIVO'),
                'current_process_stage_id' => ProcessStage::query()->firstOrFail()->id,
                'iteration_number' => 9,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status_id', 'current_process_stage_id', 'iteration_number']);

        ProcessStage::query()->update(['is_active' => false]);

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/projects', $this->validPayload(['client_id' => $client->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_process_stage_id');
    }

    public function test_project_creation_requires_active_not_deleted_client(): void
    {
        $admin = $this->createUser('administrador-geral');
        $activeClient = $this->createClient(['company_name' => 'Cliente Ativo']);
        $inactiveClient = $this->createClient([
            'company_name' => 'Cliente Inativo',
            'status_id' => $this->clientStatusId(Status::CLIENT_INACTIVE),
        ]);
        $deletedClient = $this->createClient(['company_name' => 'Cliente Excluido']);
        $deletedClient->delete();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/projects', $this->validPayload(['client_id' => $activeClient->id, 'name' => 'Projeto Ativo']))
            ->assertCreated()
            ->assertJsonPath('data.client.id', $activeClient->id);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/projects', $this->validPayload(['client_id' => $inactiveClient->id, 'name' => 'Projeto Invalido']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('client_id')
            ->assertJsonPath('errors.client_id.0', 'O cliente selecionado esta inativo e nao pode receber novos projetos.');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/projects', $this->validPayload(['client_id' => $deletedClient->id, 'name' => 'Projeto Excluido']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('client_id');
    }

    public function test_project_update_requires_active_client_but_preserves_existing_inactive_relationship(): void
    {
        $admin = $this->createUser('administrador-geral');
        $inactiveClient = $this->createClient([
            'company_name' => 'Cliente Historico',
            'status_id' => $this->clientStatusId(Status::CLIENT_INACTIVE),
        ]);
        $activeClient = $this->createClient(['company_name' => 'Cliente Novo Ativo']);
        $inactiveTarget = $this->createClient([
            'company_name' => 'Cliente Novo Inativo',
            'status_id' => $this->clientStatusId(Status::CLIENT_INACTIVE),
        ]);
        $project = $this->createProject(['client_id' => $inactiveClient->id, 'name' => 'Projeto Historico']);

        $this->assertSame($inactiveClient->id, $project->refresh()->client_id);
        $this->assertSame(Status::CLIENT_INACTIVE, $project->client->status->slug);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/projects/{$project->id}", ['name' => 'Projeto Historico Atualizado'])
            ->assertOk()
            ->assertJsonPath('data.client.id', $inactiveClient->id);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/projects/{$project->id}", ['client_id' => $inactiveTarget->id, 'name' => 'Troca Invalida'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('client_id');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/projects/{$project->id}", ['client_id' => $activeClient->id, 'name' => 'Troca Valida'])
            ->assertOk()
            ->assertJsonPath('data.client.id', $activeClient->id);
    }
    public function test_project_authorization_rules_are_enforced(): void
    {
        $client = $this->createClient();
        $project = $this->createProject(['client_id' => $client->id]);
        $developer = $this->createUser('desenvolvedor');
        $manager = $this->createUser('gerente');
        $scrumMaster = $this->createUser('scrum-master');
        $destination = ProcessStage::query()->where('name', 'Diagnóstico')->firstOrFail();
        $project->participants()->syncWithoutDetaching([$developer->id, $scrumMaster->id]);

        $this->getJson('/api/v1/projects')->assertUnauthorized();

        $this->actingAs($developer, 'sanctum')->getJson('/api/v1/projects')->assertOk();
        $this->actingAs($manager, 'sanctum')->getJson('/api/v1/projects')->assertOk();
        $this->actingAs($developer, 'sanctum')->postJson('/api/v1/projects', $this->validPayload(['client_id' => $client->id]))->assertForbidden();
        $this->actingAs($developer, 'sanctum')->patchJson("/api/v1/projects/{$project->id}", ['name' => 'Sem Permissao'])->assertForbidden();
        $this->actingAs($manager, 'sanctum')->patchJson("/api/v1/projects/{$project->id}/status", ['status' => 'INATIVO'])->assertForbidden();
        $this->actingAs($developer, 'sanctum')->postJson("/api/v1/projects/{$project->id}/move", ['to_process_stage_id' => $destination->id])->assertForbidden();
        $this->actingAs($scrumMaster, 'sanctum')->postJson("/api/v1/projects/{$project->id}/move", ['to_process_stage_id' => $destination->id])->assertOk();
        $this->actingAs($developer, 'sanctum')->postJson("/api/v1/projects/{$project->id}/start-iteration")->assertForbidden();
        $this->actingAs($developer, 'sanctum')->deleteJson("/api/v1/projects/{$project->id}")->assertForbidden();
    }

    public function test_project_can_be_updated_without_changing_controlled_fields_and_generates_audit(): void
    {
        $admin = $this->createUser('administrador-geral');
        $client = $this->createClient();
        $nextClient = $this->createClient([
            'company_name' => 'Cliente Novo',
            'document_number' => '11222333000181',
            'document_type' => 'CNPJ',
            'email' => 'novo.cliente@example.com',
        ]);
        $project = $this->createProject(['client_id' => $client->id]);

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/projects/{$project->id}", [
                'name' => 'Projeto Atualizado',
                'client_id' => $nextClient->id,
                'description' => 'Descricao atualizada.',
                'status_id' => $this->projectStatusId('INATIVO'),
                'iteration_number' => 4,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status_id', 'iteration_number']);

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/projects/{$project->id}", [
                'name' => 'Projeto Atualizado',
                'client_id' => $nextClient->id,
                'description' => 'Descricao atualizada.',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Projeto Atualizado')
            ->assertJsonPath('data.client.id', $nextClient->id)
            ->assertJsonPath('data.status.slug', 'ATIVO')
            ->assertJsonPath('data.iteration_number', 1);

        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'UPDATE',
            'entity_type' => 'PROJECT',
            'entity_id' => $project->id,
        ]);
    }

    public function test_project_status_can_change_between_active_and_inactive(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/projects/{$project->id}/status", ['status' => 'INATIVO'])
            ->assertOk()
            ->assertJsonPath('data.status.slug', 'INATIVO')
            ->assertJsonPath('data.status.entity_type', 'PROJECT');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/projects/{$project->id}/status", ['status' => 'ATIVO'])
            ->assertOk()
            ->assertJsonPath('data.status.slug', 'ATIVO');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/projects/{$project->id}/status", ['status' => 'CONCLUIDO'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame(2, AuditLog::query()->where('entity_type', 'PROJECT')->where('operation', 'UPDATE')->count());
    }

    public function test_project_can_move_between_active_stages_with_jumps_returns_history_and_iteration(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $implementation = ProcessStage::query()->where('name', 'Implementação')->firstOrFail();
        $diagnosis = ProcessStage::query()->where('name', 'Diagnóstico')->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/move", ['to_process_stage_id' => $implementation->id])
            ->assertOk()
            ->assertJsonPath('data.current_process_stage.id', $implementation->id)
            ->assertJsonPath('data.iteration_number', 1);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/move", ['to_process_stage_id' => $diagnosis->id])
            ->assertOk()
            ->assertJsonPath('data.current_process_stage.id', $diagnosis->id);

        $this->assertDatabaseHas('project_stage_movements', [
            'project_id' => $project->id,
            'iteration_number' => 1,
            'from_process_stage_id' => $project->current_process_stage_id,
            'to_process_stage_id' => $implementation->id,
            'moved_by_user_id' => $admin->id,
        ]);
        $this->assertSame(2, ProjectStageMovement::query()->where('project_id', $project->id)->count());
        $this->assertDatabaseHas('audit_logs', ['operation' => 'MOVE', 'entity_type' => 'PROJECT', 'entity_id' => $project->id]);
    }

    public function test_project_move_rejects_inactive_same_and_missing_stage_without_partial_update(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $inactiveStage = ProcessStage::query()->where('name', 'Design')->firstOrFail();
        $inactiveStage->update(['is_active' => false]);
        $originalStageId = $project->current_process_stage_id;

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/move", ['to_process_stage_id' => $project->current_process_stage_id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('to_process_stage_id');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/move", ['to_process_stage_id' => $inactiveStage->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('to_process_stage_id');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/move", ['to_process_stage_id' => 999999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('to_process_stage_id');

        $this->assertSame($originalStageId, $project->refresh()->current_process_stage_id);
        $this->assertSame(0, ProjectStageMovement::query()->where('project_id', $project->id)->count());
    }

    public function test_project_can_start_new_iteration_and_preserve_previous_history(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $implementation = ProcessStage::query()->where('name', 'Implementação')->firstOrFail();
        $initialStage = ProcessStage::query()->orderBy('sort_order')->orderBy('id')->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/move", ['to_process_stage_id' => $implementation->id])
            ->assertOk();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/start-iteration")
            ->assertOk()
            ->assertJsonPath('data.iteration_number', 2)
            ->assertJsonPath('data.current_process_stage.id', $initialStage->id)
            ->assertJsonPath('data.status.slug', 'ATIVO');

        $this->assertDatabaseHas('project_stage_movements', [
            'project_id' => $project->id,
            'iteration_number' => 1,
            'to_process_stage_id' => $implementation->id,
        ]);
        $this->assertDatabaseHas('project_stage_movements', [
            'project_id' => $project->id,
            'iteration_number' => 2,
            'from_process_stage_id' => $implementation->id,
            'to_process_stage_id' => $initialStage->id,
        ]);
        $this->assertDatabaseHas('audit_logs', ['operation' => 'START_ITERATION', 'entity_type' => 'PROJECT', 'entity_id' => $project->id]);
    }

    public function test_completed_project_returns_to_active_when_new_iteration_starts(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject(['status_id' => $this->projectStatusId('CONCLUIDO')]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/start-iteration")
            ->assertOk()
            ->assertJsonPath('data.status.slug', 'ATIVO')
            ->assertJsonPath('data.iteration_number', 2);
    }

    public function test_canceled_inactive_and_soft_deleted_projects_do_not_start_new_iteration(): void
    {
        $admin = $this->createUser('administrador-geral');
        $canceled = $this->createProject(['status_id' => $this->projectStatusId('CANCELADO')]);
        $inactive = $this->createProject(['status_id' => $this->projectStatusId('INATIVO'), 'name' => 'Projeto Inativo']);
        $deleted = $this->createProject(['name' => 'Projeto Excluido']);
        $deleted->delete();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$canceled->id}/start-iteration")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('project');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$inactive->id}/start-iteration")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('project');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$deleted->id}/start-iteration")
            ->assertNotFound();
    }

    public function test_project_can_be_completed_and_canceled_with_audit(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $cancelable = $this->createProject(['name' => 'Projeto Cancelavel']);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/complete", ['conclusion_notes' => 'Entrega concluida.'])
            ->assertOk()
            ->assertJsonPath('data.status.slug', 'CONCLUIDO');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$cancelable->id}/cancel", ['cancellation_notes' => 'Cliente pausou o projeto.'])
            ->assertOk()
            ->assertJsonPath('data.status.slug', 'CANCELADO');

        $this->assertDatabaseHas('audit_logs', ['operation' => 'COMPLETE', 'entity_type' => 'PROJECT', 'entity_id' => $project->id]);
        $this->assertDatabaseHas('audit_logs', ['operation' => 'CANCEL', 'entity_type' => 'PROJECT', 'entity_id' => $cancelable->id]);
    }

    public function test_project_movements_endpoint_returns_history_groupable_by_iteration(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();
        $destination = ProcessStage::query()->where('name', 'Diagnóstico')->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/move", ['to_process_stage_id' => $destination->id])
            ->assertOk();

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}/movements")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.iteration_number', 1)
            ->assertJsonPath('data.0.to_process_stage.name', 'Diagnóstico');
    }

    public function test_project_soft_delete_hides_record_and_generates_audit(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/projects/{$project->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
        $this->assertNotNull(Project::withTrashed()->find($project->id));

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonMissing(['name' => $project->name]);

        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'DELETE',
            'entity_type' => 'PROJECT',
            'entity_id' => $project->id,
        ]);
    }

    public function test_project_list_supports_search_filters_pagination_and_safe_sorting(): void
    {
        $admin = $this->createUser('administrador-geral');
        $alphaClient = $this->createClient(['company_name' => 'Alpha Cliente']);
        $betaClient = $this->createClient([
            'company_name' => 'Beta Consultoria',
            'document_type' => 'CNPJ',
            'document_number' => '11222333000181',
            'email' => 'beta@example.com',
        ]);
        $active = $this->createProject(['name' => 'Portal Alpha', 'client_id' => $alphaClient->id]);
        $inactive = $this->createProject([
            'name' => 'Backoffice Beta',
            'client_id' => $betaClient->id,
            'status_id' => $this->projectStatusId('INATIVO'),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/projects?search=Portal&per_page=5&sort=created_at&direction=desc')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('data.0.id', $active->id);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/projects?search=Beta')
            ->assertOk()
            ->assertJsonPath('data.0.id', $inactive->id);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/projects?client_id={$alphaClient->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.client.id', $alphaClient->id);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/projects?status=INATIVO')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status.slug', 'INATIVO');
    }

    public function test_project_status_always_uses_project_entity_type(): void
    {
        $admin = $this->createUser('administrador-geral');
        $client = $this->createClient();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/projects', $this->validPayload(['client_id' => $client->id]))
            ->assertCreated();

        $this->assertDatabaseHas('projects', [
            'id' => $response->json('data.id'),
            'status_id' => $this->projectStatusId('ATIVO'),
        ]);
    }

    public function test_project_kanban_endpoint_returns_active_stages_filtered_projects_and_authorization(): void
    {
        $admin = $this->createUser('administrador-geral');
        $developer = $this->createUser('desenvolvedor');
        $alphaClient = $this->createClient(['company_name' => 'Alpha Cliente']);
        $betaClient = $this->createClient([
            'company_name' => 'Beta Consultoria',
            'document_type' => 'CNPJ',
            'document_number' => '11222333000181',
            'email' => 'beta.kanban@example.com',
        ]);
        $planning = ProcessStage::query()->where('name', 'Planejamento')->firstOrFail();
        $diagnosis = ProcessStage::query()->where('name', 'Diagnóstico')->firstOrFail();
        $inactiveStage = ProcessStage::query()->where('name', 'Design')->firstOrFail();
        $inactiveStage->update(['is_active' => false]);

        $active = $this->createProject([
            'name' => 'Portal Alpha',
            'client_id' => $alphaClient->id,
            'current_process_stage_id' => $planning->id,
            'iteration_number' => 2,
        ]);
        $inactive = $this->createProject([
            'name' => 'Backoffice Beta',
            'client_id' => $betaClient->id,
            'current_process_stage_id' => $diagnosis->id,
            'status_id' => $this->projectStatusId('INATIVO'),
        ]);
        $deleted = $this->createProject([
            'name' => 'Projeto Excluido Kanban',
            'current_process_stage_id' => $diagnosis->id,
        ]);
        $deleted->delete();

        $this->getJson('/api/v1/projects/kanban')->assertUnauthorized();
        $this->actingAs($developer, 'sanctum')->getJson('/api/v1/projects/kanban')->assertOk();
        $boardPermission = \App\Models\Permission::query()->where('slug', 'kanban.view')->value('id');
        $developer->role->permissions()->detach($boardPermission);
        $developer->unsetRelation('role');
        $this->getJson('/api/v1/projects/kanban')->assertForbidden();
        $this->getJson('/api/v1/projects')->assertOk();

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/projects/kanban')
            ->assertOk()
            ->assertJsonPath('data.stages.0.id', $planning->id)
            ->assertJsonPath('data.stages.0.projects.0.id', $active->id)
            ->assertJsonPath('data.stages.0.projects.0.client.company_name', 'Alpha Cliente')
            ->assertJsonPath('data.stages.0.projects.0.status.slug', 'ATIVO')
            ->assertJsonPath('data.stages.0.projects.0.iteration_number', 2);

        $stages = collect($response->json('data.stages'))->keyBy('id');
        $visibleProjectIds = $stages->flatMap(fn (array $stage): array => collect($stage['projects'])->pluck('id')->all())->all();
        $this->assertFalse($stages->has($inactiveStage->id));
        $this->assertNotContains($inactive->id, $visibleProjectIds);
        $this->assertNotContains($deleted->id, $visibleProjectIds);
        $this->assertSame([$active->id], collect($stages[$planning->id]['projects'])->pluck('id')->all());
        $this->assertSame([], collect($stages[$diagnosis->id]['projects'])->pluck('id')->all());

        $filtered = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/projects/kanban?status=INATIVO&client_id={$betaClient->id}&search=Beta")
            ->assertOk()
            ->json('data.stages');

        $filteredByStage = collect($filtered)->keyBy('id');
        $this->assertSame([$inactive->id], collect($filteredByStage[$diagnosis->id]['projects'])->pluck('id')->all());
    }
    public function test_participant_membership_controls_project_visibility_and_management(): void
    {
        $admin = $this->createUser('administrador-geral');
        $developer = $this->createUser('desenvolvedor');
        $secondDeveloper = $this->createUser('desenvolvedor');
        $visible = $this->createProject(['name' => 'Projeto vinculado']);
        $hidden = $this->createProject(['name' => 'Projeto privado']);

        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/projects/{$visible->id}/participants", ['user_ids' => [$developer->id, $secondDeveloper->id]])->assertOk()->assertJsonCount(2, 'data');
        $this->actingAs($developer, 'sanctum')->getJson('/api/v1/projects')->assertOk()
            ->assertJsonFragment(['name' => 'Projeto vinculado'])->assertJsonMissing(['name' => 'Projeto privado']);
        $this->getJson("/api/v1/projects/{$visible->id}")->assertOk();
        $this->getJson("/api/v1/projects/{$hidden->id}")->assertNotFound();
        $this->getJson("/api/v1/projects/{$hidden->id}/tasks/kanban")->assertNotFound();
        $this->postJson("/api/v1/projects/{$visible->id}/participants", ['user_id' => $developer->id])->assertForbidden();
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/v1/projects/{$visible->id}/participants/{$developer->id}")->assertOk();
        $this->actingAs($developer, 'sanctum')->getJson("/api/v1/projects/{$visible->id}")->assertNotFound();
        $permission = \App\Models\Permission::where('slug', 'projects.participants')->firstOrFail();
        $developer->role->permissions()->detach($permission->id);
        $developer->unsetRelation('role');
        $this->actingAs($developer, 'sanctum')->getJson("/api/v1/projects/{$hidden->id}/participants")->assertNotFound();
        $visible->participants()->attach($developer->id);
        $this->getJson("/api/v1/projects/{$visible->id}/participants")->assertForbidden();
    }

    public function test_user_project_management_requires_permission_and_can_link_and_unlink(): void
    {
        $admin = $this->createUser('administrador-geral');
        $target = $this->createUser('desenvolvedor');
        $other = $this->createUser('gerente');
        $project = $this->createProject();
        $this->actingAs($other, 'sanctum')->getJson("/api/v1/users/{$target->id}/projects")->assertForbidden();
        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/users/{$target->id}/projects", ['project_ids' => [$project->id]])->assertOk()->assertJsonPath('data.0.linked', true);
        $this->assertDatabaseHas('project_participants', ['project_id' => $project->id, 'user_id' => $target->id]);
        $this->deleteJson("/api/v1/users/{$target->id}/projects/{$project->id}")->assertOk()->assertJsonPath('data.0.linked', false);
        $this->assertDatabaseMissing('project_participants', ['project_id' => $project->id, 'user_id' => $target->id]);
    }
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'client_id' => null,
            'name' => 'Projeto Teste',
            'description' => 'Descricao inicial do projeto.',
        ], $overrides);
    }

    private function createProject(array $attributes = []): Project
    {
        $clientId = $attributes['client_id'] ?? $this->createClient()->id;
        $statusId = $attributes['status_id'] ?? $this->projectStatusId('ATIVO');
        $stageId = $attributes['current_process_stage_id'] ?? ProcessStage::query()->orderBy('sort_order')->orderBy('id')->value('id');

        return Project::query()->create(array_merge([
            'client_id' => $clientId,
            'status_id' => $statusId,
            'current_process_stage_id' => $stageId,
            'iteration_number' => 1,
            'name' => 'Projeto Existente',
            'description' => 'Descricao do projeto existente.',
        ], $attributes));
    }

    private function createClient(array $attributes = []): Client
    {
        $statusId = $attributes['status_id'] ?? Status::query()
            ->where('entity_type', 'CLIENT')
            ->where('slug', 'ATIVO')
            ->value('id');

        return Client::query()->create(array_merge([
            'status_id' => $statusId,
            'company_name' => fake()->unique()->company(),
            'document_type' => 'CPF',
            'document_number' => (string) fake()->unique()->numerify('###########'),
            'phone' => '(11) 99999-0000',
            'address' => 'Rua Teste, 123',
            'email' => fake()->unique()->safeEmail(),
            'business_area' => 'Tecnologia',
            'initial_project_summary' => 'Resumo.',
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

    private function clientStatusId(string $slug): int
    {
        return (int) Status::query()
            ->where('entity_type', Status::CLIENT)
            ->where('slug', $slug)
            ->value('id');
    }
    private function projectStatusId(string $slug): int
    {
        return (int) Status::query()
            ->where('entity_type', 'PROJECT')
            ->where('slug', $slug)
            ->value('id');
    }
}



