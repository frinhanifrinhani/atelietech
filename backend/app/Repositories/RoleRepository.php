<?php

namespace App\Repositories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

class RoleRepository
{
    public function find(int $id): ?Role
    {
        return Role::query()->find($id);
    }

    public function findActive(int $id): ?Role
    {
        return Role::query()
            ->whereKey($id)
            ->where('is_active', true)
            ->first();
    }

    public function findBySlug(string $slug): ?Role
    {
        return Role::query()->where('slug', $slug)->first();
    }

    /** @return Collection<int, Role> */
    public function allActive(): Collection
    {
        return Role::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /** @return Collection<int, Role> */
    public function allWithPermissions(): Collection
    {
        return Role::query()->with('permissions')->get();
    }
}
