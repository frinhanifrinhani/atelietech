<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class InitialAdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = env('INITIAL_ADMIN_NAME');
        $email = env('INITIAL_ADMIN_EMAIL');
        $password = env('INITIAL_ADMIN_PASSWORD');

        if (! $name || ! $email || ! $password) {
            return;
        }

        $role = Role::query()->where('slug', 'administrador-geral')->first();

        if (! $role) {
            return;
        }

        User::query()->updateOrCreate(
            ['email' => mb_strtolower($email)],
            [
                'role_id' => $role->id,
                'name' => $name,
                'password' => $password,
                'is_active' => true,
                'must_change_password' => false,
            ],
        );
    }
}
