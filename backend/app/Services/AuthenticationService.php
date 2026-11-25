<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthenticationService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AuthorizationService $authorization,
        private readonly UserService $userService,
    ) {
    }

    /** @return array{user: User, token: string, permissions: array<int, string>} */
    public function login(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['As credenciais informadas sao invalidas.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Usuario inativo nao pode autenticar.'],
            ]);
        }

        return [
            'user' => $user,
            'token' => $user->createToken('api-token')->plainTextToken,
            'permissions' => $this->authorization->effectivePermissions($user),
        ];
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        if (! $token) {
            throw new AuthenticationException();
        }

        $token->delete();
    }

    /** @return array{user: User, token: string, permissions: array<int, string>} */
    public function changePassword(User $user, string $password): array
    {
        $updated = DB::transaction(function () use ($user, $password): User {
            $updatedUser = $this->users->update($user, [
                'password' => $password,
                'must_change_password' => false,
            ]);

            $this->users->revokeTokens($updatedUser);

            return $updatedUser;
        });

        return [
            'user' => $updated,
            'token' => $updated->createToken('api-token')->plainTextToken,
            'permissions' => $this->authorization->effectivePermissions($updated),
        ];
    }

    public function resendFirstAccess(string $email): void
    {
        try {
            DB::transaction(function () use ($email): void {
                $user = $this->users->findByEmail($email, lockForUpdate: true);
                if (! $user?->is_active || ! $user->must_change_password) {
                    return;
                }

                if (! Password::broker()->getRepository()->recentlyCreatedToken($user)) {
                    $this->userService->sendFirstAccessLink($user);
                }
            });
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /** @return array{user: User, token: string, permissions: array<int, string>} */
    public function completeFirstAccess(string $email, string $token, string $password): array
    {
        $updated = DB::transaction(function () use ($email, $token, $password): User {
            $user = $this->users->findByEmail($email, lockForUpdate: true);

            if (! $user?->is_active || ! $user->must_change_password || ! Password::broker()->tokenExists($user, $token)) {
                throw ValidationException::withMessages([
                    'token' => ['O link de primeiro acesso é inválido ou expirou.'],
                ]);
            }


            $updatedUser = $this->users->update($user, [
                'password' => $password,
                'must_change_password' => false,
            ]);

            Password::broker()->deleteToken($updatedUser);
            $this->users->revokeTokens($updatedUser);

            return $updatedUser;
        });

        return [
            'user' => $updated,
            'token' => $updated->createToken('api-token')->plainTextToken,
            'permissions' => $this->authorization->effectivePermissions($updated),
        ];
    }
}
