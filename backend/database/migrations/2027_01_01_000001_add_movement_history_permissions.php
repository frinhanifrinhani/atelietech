<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $slugs = ['projects.history', 'sprints.history', 'tasks.history'];
        foreach ($slugs as $slug) {
            DB::table('permissions')->insertOrIgnore(['name' => $slug, 'slug' => $slug, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $admin = DB::table('roles')->where('slug', 'administrador-geral')->value('id');
        if ($admin) {
            foreach (DB::table('permissions')->whereIn('slug', $slugs)->pluck('id') as $id) {
                DB::table('role_permissions')->insertOrIgnore(['role_id' => $admin, 'permission_id' => $id, 'created_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('A reversão automática removeria permissões possivelmente alteradas; use uma migração específica.');
    }
};
