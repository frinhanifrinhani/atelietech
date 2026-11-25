<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RolePermissionController extends Controller
{
    public function index(Request $request, RoleRepository $roles, PermissionRepository $permissions): array
    {
        $this->authorizeAdministrator($request);

        return [
            'roles' => $roles->allWithPermissions()->sortBy('name')->values()->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'editable' => $role->is_active && $role->slug !== Role::ADMIN_SLUG,
                'permission_ids' => $role->permissions->where('is_active', true)->pluck('id')->values(),
            ]),
            'permissions' => $permissions->allActive()->map(fn ($permission): array => [
                'id' => $permission->id,
                'slug' => $permission->slug,
                'description' => $permission->description,
                'reserved' => in_array($permission->slug, Role::ADMIN_ONLY_PERMISSIONS, true),
            ]),
        ];
    }

    public function update(Request $request, Role $role, PermissionRepository $permissions, AuditLogService $audit): array
    {
        $this->authorizeAdministrator($request);

        $data = $request->validate([
            'permission_ids' => ['present', 'array', 'list'],
            'permission_ids.*' => ['required', 'integer', 'distinct'],
            'previous_permission_ids' => ['present', 'array', 'list'],
            'previous_permission_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        return DB::transaction(function () use ($request, $role, $data, $permissions, $audit): array {
            $role = Role::query()->lockForUpdate()->findOrFail($role->id);
            abort_unless($role->is_active && $role->slug !== Role::ADMIN_SLUG, 403, 'Este perfil é somente leitura.');

            $editableIds = $permissions->allActive()->whereNotIn('slug', Role::ADMIN_ONLY_PERMISSIONS)->pluck('id');
            $requested = array_map('intval', $data['permission_ids']);
            if (array_diff($requested, $editableIds->all())) {
                throw ValidationException::withMessages([
                    'permission_ids' => ['Selecione apenas permissões disponíveis para este perfil.'],
                ]);
            }

            $before = $role->permissions()->get();
            $current = $before->pluck('id')->intersect($editableIds)->sort()->values()->all();
            $expected = array_map('intval', $data['previous_permission_ids']);
            sort($expected);
            abort_unless($expected === $current, 409, 'As permissões foram alteradas. Recarregue a lista.');

            $locked = $before->pluck('id')->diff($editableIds)->all();
            $changes = $role->permissions()->sync(array_merge($locked, $requested));
            $after = $role->permissions()->get();

            if ($changes['attached'] || $changes['detached']) {
                $audit->record(
                    user: $request->user(),
                    operation: 'UPDATE',
                    entityType: 'ROLE',
                    entityId: $role->id,
                    previousState: ['permissions' => $before->pluck('slug')->sort()->values()->all()],
                    newState: ['permissions' => $after->pluck('slug')->sort()->values()->all()],
                );
            }

            return ['permission_ids' => $after->where('is_active', true)->pluck('id')->values()];
        });
    }

    private function authorizeAdministrator(Request $request): void
    {
        $role = $request->user()->role;
        abort_unless($role?->isAdministrator(), 403, 'Acesso negado.');
    }
}
