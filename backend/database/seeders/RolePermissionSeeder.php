<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    private const ROLES = [
        'administrador-geral' => 'Administrador Geral',
        'gerente' => 'Gerente',
        'product-owner' => 'Product Owner',
        'scrum-master' => 'Scrum Master',
        'desenvolvedor' => 'Desenvolvedor',
    ];

    private const PERMISSIONS = [
        'dashboard.view',
        'kanban.view',
        'users.view',
        'users.projects',
        'users.create',
        'users.update',
        'users.activate',
        'clients.view',
        'clients.create',
        'clients.update',
        'clients.inactivate',
        'clients.delete',
        'projects.view',
        'projects.history',
            'projects.participants',
        'projects.create',
        'projects.update',
        'projects.move',
        'projects.start_iteration',
        'projects.complete',
        'projects.cancel',
        'projects.inactivate',
        'projects.delete',
        'sprints.view',
        'sprints.history',
        'sprints.create',
        'sprints.update',
        'sprints.start',
        'sprints.finish',
        'process_stages.view',
        'process_stages.create',
        'process_stages.update',
        'process_stages.reorder',
        'process_stages.inactivate',
        'tasks.view',
        'tasks.history',
        'tasks.create',
        'tasks.update',
        'tasks.transfer_sprint',
        'tasks.assign',
        'tasks.move',
        'tasks.delete',
        'subtasks.view',
        'subtasks.create',
        'subtasks.update',
        'subtasks.assign',
        'subtasks.delete',
        'task_workflow_stages.view',
        'task_workflow_stages.create',
        'task_workflow_stages.update',
        'task_workflow_stages.reorder',
        'task_workflow_stages.inactivate',
        'attachments.view',
        'attachments.upload',
        'attachments.delete',
    ];

    private const MATRIX = [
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

    public function run(): void
    {
        DB::transaction(function (): void {
            $roles = collect(self::ROLES)->mapWithKeys(
                fn (string $name, string $slug): array => [
                    $slug => Role::query()->updateOrCreate(
                        ['slug' => $slug],
                        ['name' => $name, 'is_active' => true],
                    ),
                ],
            );

            $permissions = collect(self::PERMISSIONS)->mapWithKeys(
                fn (string $slug): array => [
                    $slug => Permission::query()->updateOrCreate(
                        ['slug' => $slug],
                        ['name' => $slug, 'is_active' => true],
                    ),
                ],
            );

            Permission::query()->where('slug', 'like', 'cycles.%')->each(function (Permission $permission): void {
                DB::table('role_permissions')->where('permission_id', $permission->id)->delete();
                $permission->delete();
            });

            $roles['administrador-geral']->permissions()->sync($permissions->pluck('id')->all());

            foreach (self::MATRIX as $roleSlug => $permissionSlugs) {
                if ($roles[$roleSlug]->wasRecentlyCreated) {
                    $sprintPermissions = in_array('projects.view', $permissionSlugs, true) ? ['sprints.view'] : [];
                    if (in_array('projects.update', $permissionSlugs, true)) {
                        array_push($sprintPermissions, 'sprints.create', 'sprints.update', 'sprints.start', 'sprints.finish');
                    }
                    $roles[$roleSlug]->permissions()->sync(
                        $permissions->only([...$permissionSlugs, ...$sprintPermissions, 'dashboard.view', 'kanban.view'])->pluck('id')->all()
                    );
                }
            }
        });
    }
}
