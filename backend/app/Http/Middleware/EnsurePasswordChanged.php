<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ((bool) $request->user()?->must_change_password) {
            return response()->json([
                'message' => 'Alteracao de senha obrigatoria.',
            ], 403);
        }

        return $next($request);
    }
}
