<?php

namespace App\Http\Middleware;

use App\Services\AuthorizationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    public function __construct(private readonly AuthorizationService $authorization)
    {
    }

    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        $authorized = $user && collect($permissions)
            ->contains(fn (string $permission): bool => $this->authorization->userHasPermission($user, $permission));

        if (! $authorized) {
            return response()->json([
                'message' => 'Acesso negado.',
            ], 403);
        }

        return $next($request);
    }
}
