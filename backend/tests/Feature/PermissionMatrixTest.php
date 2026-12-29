<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_role_receives_all_permissions_through_role_permissions(): void
    {
        $adminRole = Role::query()
            ->where('slug', 'administrador-geral')
            ->with('permissions')
            ->firstOrFail();

        $this->assertSame(
            Permission::query()->count(),
            $adminRole->permissions->count(),
        );
    }

    public function test_permission_matrix_matches_module_documentation(): void
    {
        $expected = [
            'gerente' => [
                'clients.view',
                'clients.create',
                'clients.update',
                'clients.delete',
                'projects.view',
                'projects.participants',
                'projects.create',
                'projects.update',
                'projects.delete',
                'tasks.view',
                'tasks.create',
                'tasks.update',
                'tasks.assign',
                'tasks.move',
                'tasks.delete',
            ],
            'product-owner' => [
                'projects.view',
                'projects.participants',
                'projects.create',
                'projects.update',
                'projects.delete',
                'tasks.view',
                'tasks.create',
                'tasks.update',
                'tasks.assign',
                'tasks.move',
                'tasks.delete',
            ],
            'scrum-master' => [
                'projects.view',
                'projects.participants',
                'projects.move',
                'tasks.view',
                'tasks.assign',
                'tasks.move',
            ],
            'desenvolvedor' => [
                'projects.view',
                'projects.participants',
                'tasks.view',
                'tasks.move',
                'subtasks.view',
                'subtasks.create',
                'subtasks.update',
                'subtasks.assign',
            ],
        ];

        foreach ($expected as $roleSlug => $permissions) {
            $actual = Role::query()
                ->where('slug', $roleSlug)
                ->firstOrFail()
                ->permissions()
                ->pluck('slug')
                ->sort()
                ->values()
                ->all();

            $sprintPermissions = in_array('projects.view', $permissions, true) ? ['sprints.view'] : [];
            if (in_array('projects.update', $permissions, true)) {
                array_push($sprintPermissions, 'sprints.create', 'sprints.update', 'sprints.start', 'sprints.finish');
            }
            $permissions = [...$permissions, ...$sprintPermissions, 'dashboard.view', 'kanban.view'];
            sort($permissions);

            $this->assertSame($permissions, $actual, "Permissoes divergentes para {$roleSlug}.");
        }
    }

    public function test_sprint_permissions_migration_preserves_equivalent_existing_access(): void
    {
        $viewer = Role::query()->create(['name' => 'Leitura', 'slug' => 'teste-leitura', 'is_active' => true]);
        $editor = Role::query()->create(['name' => 'Edição', 'slug' => 'teste-edicao', 'is_active' => true]);
        $viewer->permissions()->sync(Permission::query()->where('slug', 'projects.view')->pluck('id'));
        $editor->permissions()->sync(Permission::query()->whereIn('slug', ['projects.view', 'projects.update'])->pluck('id'));
        $migration = require database_path('migrations/2026_12_30_000001_add_sprint_permissions.php');
        $migration->up();
        $this->assertEqualsCanonicalizing(['projects.view', 'sprints.view'], $viewer->permissions()->pluck('slug')->all());
        $this->assertEqualsCanonicalizing(['projects.view', 'projects.update', 'sprints.view', 'sprints.create', 'sprints.update', 'sprints.start', 'sprints.finish'], $editor->permissions()->pluck('slug')->all());
        $migration->up();
        $this->assertCount(7, $editor->permissions()->get());
    }

    public function test_authorization_does_not_depend_on_role_display_name(): void
    {
        $adminRole = Role::query()->where('slug', 'administrador-geral')->firstOrFail();
        $adminRole->update(['name' => 'Nome Alterado']);

        $admin = User::query()->create([
            'role_id' => $adminRole->id,
            'name' => 'Usuario Admin',
            'email' => 'admin.nome.alterado@example.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this
            ->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/users')
            ->assertOk();
    }

    public function test_only_administrators_can_manage_role_permissions(): void
    {
        $adminRole = Role::query()->where('slug', 'administrador-geral')->firstOrFail();
        $role = Role::query()->where('slug', 'desenvolvedor')->firstOrFail();
        $payload = ['permission_ids' => [], 'previous_permission_ids' => []];

        $this->getJson('/api/v1/role-permissions')->assertUnauthorized();

        $member = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($member, 'sanctum')->getJson('/api/v1/role-permissions')->assertForbidden();
        $this->putJson("/api/v1/role-permissions/{$role->id}", $payload)->assertForbidden();

        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/role-permissions')
            ->assertOk()
            ->assertJsonFragment(['name' => $adminRole->name, 'editable' => false]);
        $this->putJson("/api/v1/role-permissions/{$adminRole->id}", $payload)->assertForbidden();

        $role->update(['is_active' => false]);
        $this->putJson("/api/v1/role-permissions/{$role->id}", $payload)->assertForbidden();
    }

    public function test_permission_updates_are_validated_audited_and_preserved_on_reseed(): void
    {
        $adminRole = Role::query()->where('slug', 'administrador-geral')->firstOrFail();
        $role = Role::query()->where('slug', 'desenvolvedor')->firstOrFail();
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $member = User::factory()->create(['role_id' => $role->id]);
        $before = $role->permissions()->pluck('permissions.id')->all();
        $clients = Permission::query()->where('slug', 'clients.view')->firstOrFail();
        $reserved = Permission::query()->where('slug', 'users.update')->firstOrFail();
        $url = "/api/v1/role-permissions/{$role->id}";

        $this->actingAs($admin, 'sanctum')
            ->putJson($url, ['permission_ids' => [$reserved->id], 'previous_permission_ids' => $before])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['permission_ids']);
        $this->putJson($url, ['permission_ids' => [$clients->id], 'previous_permission_ids' => $before])
            ->assertOk()->assertExactJson(['permission_ids' => [$clients->id]]);
        $this->putJson($url, ['permission_ids' => [], 'previous_permission_ids' => $before])
            ->assertConflict();
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => 'ROLE', 'entity_id' => $role->id, 'user_id' => $admin->id, 'operation' => 'UPDATE',
        ]);

        $this->seed(RolePermissionSeeder::class);
        $this->assertSame([$clients->id], $role->permissions()->pluck('permissions.id')->all());
        $this->actingAs($member, 'sanctum')->getJson('/api/v1/clients')->assertOk();
        $this->getJson('/api/v1/projects')->assertForbidden();
    }
}
