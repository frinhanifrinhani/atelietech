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
                'projects.move',
                'tasks.view',
                'tasks.assign',
                'tasks.move',
            ],
            'desenvolvedor' => [
                'projects.view',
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

            sort($permissions);

            $this->assertSame($permissions, $actual, "Permissoes divergentes para {$roleSlug}.");
        }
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
            ->getJson('/v1/users')
            ->assertOk();
    }
}
