<?php

namespace App\Services;

use App\Models\User;

class AuthorizationService
{
    public function userHasPermission(User $user, string $permission): bool
    {
        return $user->hasPermission($permission);
    }

    /** @return array<int, string> */
    public function effectivePermissions(User $user): array
    {
        $user->loadMissing('role.permissions');

        return $user->role?->permissions
            ->filter(fn ($permission): bool => $permission->is_active && $user->role->allowsPermission($permission->slug))
            ->pluck('slug')
            ->sort()
            ->values()
            ->all() ?? [];
    }
}
