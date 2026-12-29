<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = ['sprints.view', 'sprints.create', 'sprints.update', 'sprints.start', 'sprints.finish'];
        foreach ($permissions as $slug) {
            DB::table('permissions')->insertOrIgnore(['name' => $slug, 'slug' => $slug, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $ids = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id', 'slug');
        $roles = DB::table('roles')->select('id', 'slug')->get();
        foreach ($roles as $role) {
            $existing = DB::table('role_permissions')->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                ->where('role_permissions.role_id', $role->id)->where('permissions.is_active', true)->pluck('permissions.slug')->all();
            $assign = [];
            if ($role->slug === 'administrador-geral' || in_array('projects.view', $existing, true)) $assign[] = 'sprints.view';
            if ($role->slug === 'administrador-geral' || in_array('projects.update', $existing, true)) {
                array_push($assign, 'sprints.create', 'sprints.update', 'sprints.start', 'sprints.finish');
            }
            foreach ($assign as $slug) {
                DB::table('role_permissions')->insertOrIgnore(['role_id' => $role->id, 'permission_id' => $ids[$slug], 'created_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('A reversão automática removeria permissões possivelmente alteradas; use uma migração específica.');
    }
};
