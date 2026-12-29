<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\RecoverPassword;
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
            'token' => ($token = $user->createToken('api-token', ['*'], now()->addMinutes(60)))->plainTextToken,
            'expires_at' => $token->accessToken->expires_at->toISOString(),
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
    public function changePassword(User $user, string $password, ?string $currentPassword): array
    {
        $updated = DB::transaction(function () use ($user, $password, $currentPassword): User {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            if (! $user->must_change_password && ($currentPassword === null || ! Hash::check($currentPassword, $user->password))) {
                throw ValidationException::withMessages([
                    'current_password' => ['Informe a senha atual correta.'],
                ]);
            }

            $updatedUser = $this->users->update($user, [
                'password' => $password,
                'must_change_password' => false,
            ]);

            Password::broker()->deleteToken($updatedUser);
            Password::broker('account_recovery')->deleteToken($updatedUser);
            $this->users->revokeTokens($updatedUser);

            return $updatedUser;
        });

        return [
            'user' => $updated,
            'token' => ($token = $updated->createToken('api-token', ['*'], now()->addMinutes(60)))->plainTextToken,
            'expires_at' => $token->accessToken->expires_at->toISOString(),
            'permissions' => $this->authorization->effectivePermissions($updated),
        ];
    }

    public function requestPasswordReset(string $email): void
    {
        $this->sendPasswordLink($email, firstAccess: false);
    }

    public function resendFirstAccess(string $email): void
    {
        $this->sendPasswordLink($email, firstAccess: true);
    }

    private function sendPasswordLink(string $email, bool $firstAccess): void
    {
        try {
            DB::transaction(function () use ($email, $firstAccess): void {
                $user = $this->users->findByEmail($email, lockForUpdate: true);
                if (! $user?->is_active || $user->must_change_password !== $firstAccess) {
                    return;
                }

                $broker = Password::broker($firstAccess ? null : 'account_recovery');
                if ($broker->getRepository()->recentlyCreatedToken($user)) {
                    return;
                }

                if ($firstAccess) {
                    $this->userService->sendFirstAccessLink($user);
                } else {
                    $user->notify(new RecoverPassword($broker->createToken($user)));
                }
            });
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /** @return array{user: User, token: string, permissions: array<int, string>} */
    public function completeFirstAccess(string $email, string $token, string $password): array
    {
        $updated = $this->consumePasswordLink($email, $token, $password, firstAccess: true);

        return [
            'user' => $updated,
            'token' => ($token = $updated->createToken('api-token', ['*'], now()->addMinutes(60)))->plainTextToken,
            'expires_at' => $token->accessToken->expires_at->toISOString(),
            'permissions' => $this->authorization->effectivePermissions($updated),
        ];
    }

    public function resetPassword(string $email, string $token, string $password): void
    {
        $this->consumePasswordLink($email, $token, $password, firstAccess: false);
    }

    private function consumePasswordLink(string $email, string $token, string $password, bool $firstAccess): User
    {
        return DB::transaction(function () use ($email, $token, $password, $firstAccess): User {
            $user = $this->users->findByEmail($email, lockForUpdate: true);

            $broker = Password::broker($firstAccess ? null : 'account_recovery');

            if (! $user?->is_active || $user->must_change_password !== $firstAccess || ! $broker->tokenExists($user, $token)) {
                throw ValidationException::withMessages([
                    'token' => [$firstAccess ? 'O link de primeiro acesso é inválido ou expirou.' : 'O link de recuperação é inválido ou expirou.'],
                ]);
            }

            $updatedUser = $this->users->update($user, [
                'password' => $password,
                'must_change_password' => false,
            ]);

            $broker->deleteToken($updatedUser);
            $this->users->revokeTokens($updatedUser);

            return $updatedUser;
        });
    }
}
