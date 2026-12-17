<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        $id = DB::table('permissions')->where('slug', 'users.projects')->value('id');
        if (! $id) $id = DB::table('permissions')->insertGetId(['name' => 'users.projects', 'slug' => 'users.projects', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $role = DB::table('roles')->where('slug', 'administrador-geral')->value('id');
        if ($role) DB::table('role_permissions')->insertOrIgnore(['role_id' => $role, 'permission_id' => $id, 'created_at' => now()]);
    }
    public function down(): void {
        $id = DB::table('permissions')->where('slug', 'users.projects')->value('id');
        DB::table('role_permissions')->where('permission_id', $id)->delete();
        DB::table('permissions')->where('id', $id)->delete();
    }
};
