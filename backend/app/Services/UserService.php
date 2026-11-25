<?php

namespace App\Services;

use App\Mail\WelcomeUserMail;
use App\Models\User;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class UserService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly RoleRepository $roles,
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function list(array $filters = []): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 10);
        if (! in_array($perPage, [5, 10, 25, 50], true)) {
            $perPage = 10;
        }

        return $this->users->paginate($filters, $perPage);
    }

    public function show(int $id): User
    {
        $user = $this->users->find($id);

        abort_if(! $user, 404, 'Usuario nao encontrado.');

        return $user;
    }

    public function create(array $data): User
    {
        $this->ensureActiveRole((int) $data['role_id']);

        $initialPassword = $this->generateInitialPassword();

        $user = DB::transaction(fn (): User => $this->users->create([
            'role_id' => $data['role_id'],
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password' => $initialPassword,
            'is_active' => true,
            'must_change_password' => true,
        ]));

        try {
            $this->sendFirstAccessLink($user);
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'email' => ['Usuario criado, mas nao foi possivel enviar o e-mail de primeiro acesso. Verifique a configuracao de e-mail.'],
            ]);
        }

        return $user;
    }

    public function update(User $user, array $data): User
    {
        if (isset($data['role_id'])) {
            $this->ensureActiveRole((int) $data['role_id']);
        }

        if (array_key_exists('email', $data)) {
            $data['email'] = mb_strtolower($data['email']);
        }

        return DB::transaction(fn (): User => $this->users->update($user, $data));
    }

    public function setActive(User $user, bool $isActive): User
    {
        return DB::transaction(function () use ($user, $isActive): User {
            $updated = $this->users->setActive($user, $isActive);

            if (! $isActive) {
                $this->users->revokeTokens($updated);
            }

            return $updated;
        });
    }

    private function ensureActiveRole(int $roleId): void
    {
        if (! $this->roles->findActive($roleId)) {
            throw ValidationException::withMessages([
                'role_id' => ['O perfil informado nao existe ou esta inativo.'],
            ]);
        }
    }

    private function generateInitialPassword(): string
    {
        $groups = [
            'ABCDEFGHJKLMNPQRSTUVWXYZ',
            'abcdefghijkmnopqrstuvwxyz',
            '23456789',
            '!@#$%^&*()-_=+',
        ];

        $password = array_map(
            fn (string $characters): string => $characters[random_int(0, strlen($characters) - 1)],
            $groups,
        );

        $allCharacters = implode('', $groups);

        while (count($password) < 16) {
            $password[] = $allCharacters[random_int(0, strlen($allCharacters) - 1)];
        }

        for ($i = count($password) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$password[$i], $password[$j]] = [$password[$j], $password[$i]];
        }

        return implode('', $password);
    }

    public function sendFirstAccessLink(User $user): void
    {
        $token = Password::broker()->createToken($user);
        Mail::to($user->email)->send(new WelcomeUserMail(
            user: $user,
            firstAccessUrl: $this->firstAccessUrl($user->email, $token),
        ));
    }

    private function firstAccessUrl(string $email, string $token): string
    {
        $frontendUrl = rtrim((string) config('app.frontend_url', config('app.url')), '/');

        return $frontendUrl.'/first-access?'.http_build_query([
            'email' => $email,
            'token' => $token,
        ]);
    }
}
