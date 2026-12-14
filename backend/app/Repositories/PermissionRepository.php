<?php

namespace App\Repositories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Collection;

class PermissionRepository
{
    /** @return Collection<int, Permission> */
    public function allActive(): Collection
    {
        return Permission::query()
            ->where('is_active', true)
            ->orderBy('slug')
            ->get();
    }

    public function count(): int
    {
        return Permission::query()->count();
    }
}
