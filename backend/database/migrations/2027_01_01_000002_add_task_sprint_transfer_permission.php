<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $slug = 'tasks.transfer_sprint';
        DB::table('permissions')->insertOrIgnore(['name' => $slug, 'slug' => $slug, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $admin = DB::table('roles')->where('slug', 'administrador-geral')->value('id');
        $permission = DB::table('permissions')->where('slug', $slug)->value('id');
        if ($admin && $permission) DB::table('role_permissions')->insertOrIgnore(['role_id' => $admin, 'permission_id' => $permission, 'created_at' => now()]);
    }

    public function down(): void
    {
        throw new RuntimeException('A reversão automática removeria permissões possivelmente alteradas; use uma migração específica.');
    }
};
