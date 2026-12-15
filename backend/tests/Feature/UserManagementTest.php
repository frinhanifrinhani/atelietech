<?php

namespace Tests\Feature;

use App\Mail\WelcomeUserMail;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_user_with_users_view_permission_can_list_users(): void
    {
        $admin = $this->createUser('administrador-geral');

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_user_list_can_be_filtered_and_sorted(): void
    {
        $admin = $this->createUser('administrador-geral', [
            'name' => 'Administrador',
            'email' => 'admin@example.com',
        ]);
        $developerRole = Role::query()->where('slug', 'desenvolvedor')->firstOrFail();
        $managerRole = Role::query()->where('slug', 'gerente')->firstOrFail();

        User::query()->create([
            'role_id' => $developerRole->id,
            'name' => 'Bruno Dev',
            'email' => 'bruno.dev@example.com',
            'password' => Hash::make('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);
        User::query()->create([
            'role_id' => $managerRole->id,
            'name' => 'Ana Gerente',
            'email' => 'ana.gerente@example.com',
            'password' => Hash::make('password'),
            'is_active' => false,
            'must_change_password' => false,
        ]);

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/users?search=gerente&status=inactive&per_page=5&sort=name&direction=desc')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Ana Gerente')
            ->assertJsonPath('data.0.is_active', false)
            ->assertJsonPath('data.0.role.slug', 'gerente');
    }

    public function test_user_without_users_view_permission_cannot_list_users(): void
    {
        $developer = $this->createUser('desenvolvedor');

        $this
            ->actingAs($developer, 'sanctum')
            ->getJson('/api/v1/users')
            ->assertForbidden()
            ->assertJsonPath('message', 'Acesso negado.');
    }

    public function test_user_with_users_create_permission_can_create_user(): void
    {
        Mail::fake();

        $admin = $this->createUser('administrador-geral');
        $role = Role::query()->where('slug', 'desenvolvedor')->firstOrFail();

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'role_id' => $role->id,
                'name' => 'Nova Pessoa',
                'email' => 'nova.pessoa@example.com',
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Usuario cadastrado. O link de primeiro acesso foi enviado por e-mail.')
            ->assertJsonPath('data.email', 'nova.pessoa@example.com')
            ->assertJsonPath('data.must_change_password', true)
            ->assertJsonMissing(['password']);

        $this->assertDatabaseHas('users', [
            'email' => 'nova.pessoa@example.com',
            'role_id' => $role->id,
            'is_active' => true,
            'must_change_password' => true,
        ]);

        $firstAccessUrl = null;

        Mail::assertSent(WelcomeUserMail::class, function (WelcomeUserMail $mail) use (&$firstAccessUrl): bool {
            $firstAccessUrl = $mail->firstAccessUrl;

            return $mail->hasTo('nova.pessoa@example.com')
                && $mail->user->email === 'nova.pessoa@example.com'
                && Str::startsWith($mail->firstAccessUrl, 'http://localhost:5174/first-access?')
                && Str::contains($mail->firstAccessUrl, 'email=nova.pessoa%40example.com')
                && Str::contains($mail->firstAccessUrl, 'token=');
        });

        $created = User::query()->where('email', 'nova.pessoa@example.com')->firstOrFail();

        $this->assertNotNull($firstAccessUrl);
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $created->email,
        ]);
        $this->assertTrue((bool) $created->password);
    }

    public function test_user_creation_rejects_password_payload(): void
    {
        Mail::fake();

        $admin = $this->createUser('administrador-geral');
        $role = Role::query()->where('slug', 'desenvolvedor')->firstOrFail();

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'role_id' => $role->id,
                'name' => 'Nova Pessoa',
                'email' => 'senha.payload@example.com',
                'password' => 'Secret123!',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        Mail::assertNothingSent();
    }

    public function test_user_with_user_management_permission_can_list_active_roles(): void
    {
        $admin = $this->createUser('administrador-geral');

        Role::query()->create([
            'name' => 'Perfil Inativo',
            'slug' => 'perfil-inativo',
            'description' => null,
            'is_active' => false,
        ]);

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/roles')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Administrador Geral'])
            ->assertJsonMissing(['name' => 'Perfil Inativo']);
    }

    public function test_user_creation_rejects_duplicate_email(): void
    {
        $admin = $this->createUser('administrador-geral');
        $role = Role::query()->where('slug', 'desenvolvedor')->firstOrFail();

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'role_id' => $role->id,
                'name' => 'Nova Pessoa',
                'email' => $admin->email,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_user_creation_rejects_inactive_role(): void
    {
        $admin = $this->createUser('administrador-geral');
        $inactiveRole = Role::query()->create([
            'name' => 'Papel Inativo',
            'slug' => 'papel-inativo',
            'description' => null,
            'is_active' => false,
        ]);

        $this
            ->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'role_id' => $inactiveRole->id,
                'name' => 'Nova Pessoa',
                'email' => 'papel.inativo@example.com',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role_id');
    }

    public function test_user_with_users_update_permission_can_update_user(): void
    {
        $admin = $this->createUser('administrador-geral');
        $target = $this->createUser('desenvolvedor');
        $managerRole = Role::query()->where('slug', 'gerente')->firstOrFail();

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/users/{$target->id}", [
                'role_id' => $managerRole->id,
                'name' => 'Pessoa Atualizada',
                'email' => 'pessoa.atualizada@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Pessoa Atualizada')
            ->assertJsonPath('data.role.slug', 'gerente');
    }

    public function test_user_with_users_activate_permission_can_change_active_status_and_revoke_tokens(): void
    {
        $admin = $this->createUser('administrador-geral');
        $target = $this->createUser('desenvolvedor');
        $targetToken = $target->createToken('api-token')->plainTextToken;

        $this
            ->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/users/{$target->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->app['auth']->forgetGuards();

        $this
            ->withToken($targetToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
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
