<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class UserRepository
{
    /** @param array<string, mixed> $filters */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = User::query()
            ->select('users.*')
            ->with('role.permissions');

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $needle = mb_strtolower($search);

            $query->where(function ($inner) use ($needle): void {
                $inner
                    ->whereRaw('LOWER(users.name) LIKE ?', ["%{$needle}%"])
                    ->orWhereRaw('LOWER(users.email) LIKE ?', ["%{$needle}%"])
                    ->orWhereHas('role', function ($roleQuery) use ($needle): void {
                        $roleQuery->whereRaw('LOWER(name) LIKE ?', ["%{$needle}%"]);
                    });
            });
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if (in_array($status, ['active', 'pending', 'inactive'], true)) {
            $query->where('users.is_active', $status !== 'inactive');

            if ($status !== 'inactive') {
                $query->where('users.must_change_password', $status === 'pending');
            }
        }

        $sort = (string) ($filters['sort'] ?? 'name');
        $direction = strtolower((string) ($filters['direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedSorts = ['name', 'email', 'created_at', 'role'];

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'name';
        }

        if ($sort === 'role') {
            $query
                ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                ->orderBy('roles.name', $direction);
        } else {
            $query->orderBy("users.{$sort}", $direction);
        }

        return $query
            ->orderBy('users.id')
            ->paginate($perPage);
    }

    public function find(int $id): ?User
    {
        return User::query()
            ->with('role.permissions')
            ->find($id);
    }

    public function findByEmail(string $email, bool $lockForUpdate = false): ?User
    {
        return User::query()
            ->with('role.permissions')
            ->where('email', mb_strtolower($email))
            ->when($lockForUpdate, fn ($query) => $query->lockForUpdate())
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
