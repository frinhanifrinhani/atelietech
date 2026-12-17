<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $id = DB::table('permissions')->where('slug', 'projects.participants')->value('id');
        if (! $id) {
            $id = DB::table('permissions')->insertGetId(['name' => 'projects.participants', 'slug' => 'projects.participants', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $viewId = DB::table('permissions')->where('slug', 'projects.view')->value('id');
        foreach (DB::table('role_permissions')->where('permission_id', $viewId)->pluck('role_id') as $roleId) {
            DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $id, 'created_at' => now()]);
        }
    }
    public function down(): void
    {
        $id = DB::table('permissions')->where('slug', 'projects.participants')->value('id');
        DB::table('role_permissions')->where('permission_id', $id)->delete();
        DB::table('permissions')->where('id', $id)->delete();
    }
};
