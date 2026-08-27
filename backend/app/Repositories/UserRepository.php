<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class UserRepository
{
    /** @return LengthAwarePaginator<User> */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return User::query()
            ->with('role.permissions')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function find(int $id): ?User
    {
        return User::query()
            ->with('role.permissions')
            ->find($id);
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()
            ->with('role.permissions')
            ->where('email', mb_strtolower($email))
            ->first();
    }

    public function create(array $data): User
    {
        return User::query()->create($data)->load('role.permissions');
    }

    public function update(User $user, array $data): User
    {
        $user->fill($data);
        $user->save();

        return $user->load('role.permissions');
    }

    public function setActive(User $user, bool $isActive): User
    {
        $user->forceFill(['is_active' => $isActive])->save();

        return $user->load('role.permissions');
    }

    public function revokeTokens(User $user): void
    {
        $user->tokens()->delete();
    }

    /** @return Collection<int, User> */
    public function allWithPermissions(): Collection
    {
        return User::query()->with('role.permissions')->get();
    }
}
