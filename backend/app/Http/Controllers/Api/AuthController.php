<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ChangePasswordRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\FirstAccessRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthenticationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthenticationService $authentication)
    {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authentication->login(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
        );

        return response()->json([
            'user' => (new UserResource($result['user']))->resolve($request),
            'token' => $result['token'],
            'expires_at' => $result['expires_at'],
            'permissions' => $result['permissions'],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authentication->logout($request->user());

        return response()->json(null, 204);
    }

    public function me(Request $request): UserResource
    {
        return (new UserResource($request->user()->load('role.permissions')))->additional([
            'expires_at' => $request->user()->currentAccessToken()?->created_at?->copy()->addMinutes(60)->toISOString(),
        ]);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $result = $this->authentication->changePassword(
            $request->user(),
            $request->string('password')->toString(),
            $request->validated('current_password'),
        );

        return response()->json([
            'message' => 'Senha alterada com sucesso.',
            'user' => (new UserResource($result['user']))->resolve($request),
            'token' => $result['token'],
            'expires_at' => $result['expires_at'],
            'permissions' => $result['permissions'],
        ]);
    }

    public function requestPasswordReset(Request $request): JsonResponse
    {
        $validated = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $this->authentication->requestPasswordReset($validated['email']);

        return response()->json([
            'message' => 'Se a conta estiver apta a recuperar a senha, você receberá um link por e-mail. Confira também a caixa de spam.',
        ]);
    }

    public function resetPassword(FirstAccessRequest $request): JsonResponse
    {
        $this->authentication->resetPassword(
            $request->string('email')->toString(),
            $request->string('token')->toString(),
            $request->string('password')->toString(),
        );

        return response()->json(['message' => 'Senha redefinida com sucesso.']);
    }

    public function resendFirstAccess(Request $request): JsonResponse
    {
        $validated = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $this->authentication->resendFirstAccess($validated['email']);

        return response()->json([
            'message' => 'Se houver um primeiro acesso pendente para este e-mail, você receberá um link. Confira também a caixa de spam.',
        ]);
    }

    public function firstAccess(FirstAccessRequest $request): JsonResponse
    {
        $result = $this->authentication->completeFirstAccess(
            $request->string('email')->toString(),
            $request->string('token')->toString(),
            $request->string('password')->toString(),
        );

        return response()->json([
            'message' => 'Senha definida com sucesso.',
            'user' => (new UserResource($result['user']))->resolve($request),
            'token' => $result['token'],
            'expires_at' => $result['expires_at'],
            'permissions' => $result['permissions'],
        ]);
    }
}
