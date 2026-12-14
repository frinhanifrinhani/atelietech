<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissionId = DB::table('permissions')->where('slug', 'kanban.view')->value('id');
        if ($permissionId) {
            return;
        }

        $permissionId = DB::table('permissions')->insertGetId([
            'name' => 'kanban.view',
            'slug' => 'kanban.view',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('role_permissions')
            ->where('permission_id', DB::table('permissions')->where('slug', 'projects.view')->value('id'))
            ->select('role_id')
            ->chunkById(100, function ($roles) use ($permissionId): void {
                DB::table('role_permissions')->insert($roles->map(fn ($role): array => [
                    'role_id' => $role->role_id,
                    'permission_id' => $permissionId,
                ])->all());
            }, 'role_id');
    }

    public function down(): void
    {
        DB::table('permissions')->where('slug', 'kanban.view')->delete();
    }
};
