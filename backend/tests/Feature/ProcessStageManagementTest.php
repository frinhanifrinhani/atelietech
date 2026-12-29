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
