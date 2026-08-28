<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Project;
use App\Models\Role;
use App\Models\Status;
use App\Models\User;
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
        ]);
    }

    public function test_project_can_be_created_with_initial_status_and_audit(): void
    {
        $admin = $this->createUser('administrador-geral');
        $client = $this->createClient();

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/v1/projects', $this->validPayload(['client_id' => $client->id]))
            ->assertCreated()
            ->assertJsonPath('message', 'Projeto cadastrado com sucesso.')
            ->assertJsonPath('data.name', 'Projeto Teste')
            ->assertJsonPath('data.client.id', $client->id)
            ->assertJsonPath('data.status.entity_type', 'PROJECT')
            ->assertJsonPath('data.status.slug', 'ATIVO')
            ->assertJsonMissing(['status_id']);

        $project = Project::query()->where('name', 'Projeto Teste')->firstOrFail();

        $this->assertSame('PROJECT', $project->status->entity_type);
        $this->assertSame('ATIVO', $project->status->slug);
        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'CREATE',
            'entity_type' => 'PROJECT',
            'entity_id' => $project->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_project_creation_rejects_required_fields_and_external_status(): void
    {
        $admin = $this->createUser('administrador-geral');
        $client = $this->createClient();

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/v1/projects', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['client_id', 'name']);

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/v1/projects', $this->validPayload([
                'client_id' => $client->id,
                'status_id' => $this->projectStatusId('INATIVO'),
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status_id');
    }

    public function test_project_authorization_rules_are_enforced(): void
    {
        $client = $this->createClient();
        $project = $this->createProject(['client_id' => $client->id]);
        $developer = $this->createUser('desenvolvedor');
        $manager = $this->createUser('gerente');

        $this->getJson('/v1/projects')->assertUnauthorized();

        $this
            ->actingAs($developer, 'sanctum')
            ->getJson('/v1/projects')
            ->assertForbidden();

        $this
            ->actingAs($manager, 'sanctum')
            ->getJson('/v1/projects')
            ->assertOk();

        $this
            ->actingAs($developer, 'sanctum')
            ->postJson('/v1/projects', $this->validPayload(['client_id' => $client->id]))
            ->assertForbidden();

        $this
            ->actingAs($developer, 'sanctum')
            ->patchJson("/v1/projects/{$project->id}", ['name' => 'Sem Permissao'])
            ->assertForbidden();

        $this
            ->actingAs($manager, 'sanctum')
            ->patchJson("/v1/projects/{$project->id}/status", ['status' => 'INATIVO'])
            ->assertForbidden();

        $this
            ->actingAs($developer, 'sanctum')
            ->deleteJson("/v1/projects/{$project->id}")
            ->assertForbidden();
    }

    public function test_project_can_be_updated_without_changing_status_and_generates_audit(): void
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
            ->patchJson("/v1/projects/{$project->id}", [
                'name' => 'Projeto Atualizado',
                'client_id' => $nextClient->id,
                'description' => 'Descricao atualizada.',
                'status_id' => $this->projectStatusId('INATIVO'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status_id');

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/v1/projects/{$project->id}", [
                'name' => 'Projeto Atualizado',
                'client_id' => $nextClient->id,
                'description' => 'Descricao atualizada.',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Projeto Atualizado')
            ->assertJsonPath('data.client.id', $nextClient->id)
            ->assertJsonPath('data.status.slug', 'ATIVO');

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

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/v1/projects/{$project->id}/status", ['status' => 'INATIVO'])
            ->assertOk()
            ->assertJsonPath('data.status.slug', 'INATIVO')
            ->assertJsonPath('data.status.entity_type', 'PROJECT');

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/v1/projects/{$project->id}/status", ['status' => 'ATIVO'])
            ->assertOk()
            ->assertJsonPath('data.status.slug', 'ATIVO');

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/v1/projects/{$project->id}/status", ['status' => 'CONCLUIDO'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame(2, AuditLog::query()->where('entity_type', 'PROJECT')->where('operation', 'UPDATE')->count());
    }

    public function test_project_soft_delete_hides_record_and_generates_audit(): void
    {
        $admin = $this->createUser('administrador-geral');
        $project = $this->createProject();

        $this
            ->actingAs($admin, 'sanctum')
            ->deleteJson("/v1/projects/{$project->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
        $this->assertNotNull(Project::withTrashed()->find($project->id));

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/v1/projects')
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

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/v1/projects?search=Portal&per_page=5&sort=created_at&direction=desc')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('data.0.id', $active->id);

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/v1/projects?search=Beta')
            ->assertOk()
            ->assertJsonPath('data.0.id', $inactive->id);

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson("/v1/projects?client_id={$alphaClient->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.client.id', $alphaClient->id);

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/v1/projects?status=INATIVO')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status.slug', 'INATIVO');
    }

    public function test_project_status_always_uses_project_entity_type(): void
    {
        $admin = $this->createUser('administrador-geral');
        $client = $this->createClient();

        $response = $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/v1/projects', $this->validPayload(['client_id' => $client->id]))
            ->assertCreated();

        $this->assertDatabaseHas('projects', [
            'id' => $response->json('data.id'),
            'status_id' => $this->projectStatusId('ATIVO'),
        ]);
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

        return Project::query()->create(array_merge([
            'client_id' => $clientId,
            'status_id' => $statusId,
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
            'company_name' => 'Cliente Existente',
            'document_type' => 'CPF',
            'document_number' => '52998224725',
            'phone' => '(11) 99999-0000',
            'address' => 'Rua Teste, 123',
            'email' => 'cliente.existente@example.com',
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

    private function projectStatusId(string $slug): int
    {
        return (int) Status::query()
            ->where('entity_type', 'PROJECT')
            ->where('slug', $slug)
            ->value('id');
    }
}
