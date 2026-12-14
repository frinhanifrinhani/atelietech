<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissionId = DB::table('permissions')->where('slug', 'dashboard.view')->value('id');
        if ($permissionId) {
            return;
        }

        $permissionId = DB::table('permissions')->insertGetId([
            'name' => 'dashboard.view',
            'slug' => 'dashboard.view',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('roles')->select('id')->chunkById(100, function ($roles) use ($permissionId): void {
            DB::table('role_permissions')->insert($roles->map(fn ($role): array => [
                'role_id' => $role->id,
                'permission_id' => $permissionId,
            ])->all());
        });
    }

    public function down(): void
    {
        DB::table('permissions')->where('slug', 'dashboard.view')->delete();
    }
};
