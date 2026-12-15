<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Role;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientManagementTest extends TestCase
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

    public function test_client_with_valid_cpf_can_be_created_with_initial_status_and_audit(): void
    {
        $admin = $this->createUser('administrador-geral');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload([
                'document_type' => 'CPF',
                'document_number' => '529.982.247-25',
            ]))
            ->assertCreated()
            ->assertJsonPath('message', 'Cliente cadastrado com sucesso.')
            ->assertJsonPath('data.document_number', '52998224725')
            ->assertJsonPath('data.status.entity_type', 'CLIENT')
            ->assertJsonPath('data.status.slug', 'ATIVO')
            ->assertJsonMissing(['status_id']);

        $client = Client::query()->where('document_number', '52998224725')->firstOrFail();

        $this->assertNotNull($client->registered_at);
        $this->assertSame('CLIENT', $client->status->entity_type);
        $this->assertSame('ATIVO', $client->status->slug);
        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'CREATE',
            'entity_type' => 'CLIENT',
            'entity_id' => $client->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_client_with_valid_cnpj_can_be_created(): void
    {
        $admin = $this->createUser('administrador-geral');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload([
                'document_type' => 'CNPJ',
                'document_number' => '11.222.333/0001-81',
            ]))
            ->assertCreated()
            ->assertJsonPath('data.document_number', '11222333000181');
    }

    public function test_client_creation_rejects_invalid_documents_and_required_fields(): void
    {
        $admin = $this->createUser('administrador-geral');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload([
                'document_type' => 'CPF',
                'document_number' => '111.111.111-11',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('document_number');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload([
                'document_type' => 'CNPJ',
                'document_number' => '00.000.000/0000-00',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('document_number');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/clients', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_name', 'document_type', 'document_number', 'email']);

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload(['email' => 'email-invalido']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_client_document_is_unique_even_after_soft_delete_but_email_is_not_unique(): void
    {
        $admin = $this->createUser('administrador-geral');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload([
                'email' => 'contato@cliente.test',
            ]))
            ->assertCreated();

        $client = Client::query()->firstOrFail();
        $client->delete();

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload([
                'email' => 'outro@cliente.test',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('document_number');

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload([
                'document_type' => 'CNPJ',
                'document_number' => '11.222.333/0001-81',
                'email' => 'contato@cliente.test',
            ]))
            ->assertCreated();
    }

    public function test_client_authorization_rules_are_enforced(): void
    {
        $client = $this->createClient();
        $developer = $this->createUser('desenvolvedor');
        $manager = $this->createUser('gerente');

        $this->getJson('/api/v1/clients')->assertUnauthorized();

        $this
            ->actingAs($developer, 'sanctum')
            ->getJson('/api/v1/clients')
            ->assertForbidden();

        $this
            ->actingAs($manager, 'sanctum')
            ->getJson('/api/v1/clients')
            ->assertOk();

        $this
            ->actingAs($developer, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload())
            ->assertForbidden();

        $this
            ->actingAs($developer, 'sanctum')
            ->patchJson("/api/v1/clients/{$client->id}", ['company_name' => 'Sem Permissao'])
            ->assertForbidden();

        $this
            ->actingAs($manager, 'sanctum')
            ->patchJson("/api/v1/clients/{$client->id}/status", ['status' => 'INATIVO'])
            ->assertForbidden();

        $this
            ->actingAs($developer, 'sanctum')
            ->deleteJson("/api/v1/clients/{$client->id}")
            ->assertForbidden();
    }

    public function test_client_can_be_updated_without_changing_status_and_generates_audit(): void
    {
        $admin = $this->createUser('administrador-geral');
        $client = $this->createClient();

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/clients/{$client->id}", [
                'company_name' => 'Cliente Atualizado',
                'document_type' => 'CPF',
                'document_number' => '529.982.247-25',
                'email' => 'novo@example.com',
                'status_id' => Status::query()->where('entity_type', 'CLIENT')->where('slug', 'INATIVO')->value('id'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status_id');

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/clients/{$client->id}", [
                'company_name' => 'Cliente Atualizado',
                'document_type' => 'CPF',
                'document_number' => '529.982.247-25',
                'email' => 'novo@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('data.company_name', 'Cliente Atualizado')
            ->assertJsonPath('data.status.slug', 'ATIVO');

        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'UPDATE',
            'entity_type' => 'CLIENT',
            'entity_id' => $client->id,
        ]);
    }

    public function test_client_status_can_change_between_active_and_inactive(): void
    {
        $admin = $this->createUser('administrador-geral');
        $client = $this->createClient();

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/clients/{$client->id}/status", ['status' => 'INATIVO'])
            ->assertOk()
            ->assertJsonPath('data.status.slug', 'INATIVO')
            ->assertJsonPath('data.status.entity_type', 'CLIENT');

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/clients/{$client->id}/status", ['status' => 'ATIVO'])
            ->assertOk()
            ->assertJsonPath('data.status.slug', 'ATIVO');

        $this->assertSame(2, AuditLog::query()->where('entity_type', 'CLIENT')->where('operation', 'UPDATE')->count());
    }

    public function test_client_soft_delete_hides_record_and_generates_audit(): void
    {
        $admin = $this->createUser('administrador-geral');
        $client = $this->createClient();

        $this
            ->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/clients/{$client->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('clients', ['id' => $client->id]);
        $this->assertNotNull(Client::withTrashed()->find($client->id));

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/clients')
            ->assertOk()
            ->assertJsonMissing(['company_name' => $client->company_name]);

        $this->assertDatabaseHas('audit_logs', [
            'operation' => 'DELETE',
            'entity_type' => 'CLIENT',
            'entity_id' => $client->id,
        ]);
    }

    public function test_client_list_supports_search_status_filter_pagination_and_safe_sorting(): void
    {
        $admin = $this->createUser('administrador-geral');
        $active = $this->createClient(['company_name' => 'Alpha Sistemas', 'email' => 'alpha@example.com']);
        $inactive = $this->createClient([
            'company_name' => 'Beta Consultoria',
            'document_type' => 'CNPJ',
            'document_number' => '11222333000181',
            'email' => 'beta@example.com',
            'status_id' => Status::query()->where('entity_type', 'CLIENT')->where('slug', 'INATIVO')->value('id'),
        ]);

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/clients?search=Alpha&per_page=5&sort=registered_at&direction=desc')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('data.0.id', $active->id);

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/clients?search=11222333')
            ->assertOk()
            ->assertJsonPath('data.0.id', $inactive->id);

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/clients?status=INATIVO')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status.slug', 'INATIVO');
    }

    public function test_client_status_always_uses_client_entity_type(): void
    {
        $admin = $this->createUser('administrador-geral');

        $response = $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/clients', $this->validPayload())
            ->assertCreated();

        $this->assertDatabaseHas('clients', [
            'id' => $response->json('data.id'),
            'status_id' => Status::query()
                ->where('entity_type', 'CLIENT')
                ->where('slug', 'ATIVO')
                ->value('id'),
        ]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'company_name' => 'Cliente Teste',
            'document_type' => 'CPF',
            'document_number' => '529.982.247-25',
            'phone' => '(11) 99999-0000',
            'address' => 'Rua Teste, 123',
            'email' => 'cliente@example.com',
            'business_area' => 'Tecnologia',
            'initial_project_summary' => 'Resumo inicial da necessidade.',
        ], $overrides);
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
}
