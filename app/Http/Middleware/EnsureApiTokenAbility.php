<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiTokenAbility
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $token = $request->user()?->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            abort_unless($token->can($ability), 403, 'Este token não permite esta operação.');
        } else {
            abort_unless($ability === 'app:access', 403, 'É necessário um token de inspeção.');
        }

        return $next($request);
    }
}
