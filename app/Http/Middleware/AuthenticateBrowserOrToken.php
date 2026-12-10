<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateBrowserOrToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->bearerToken()) {
            $guards = config('sanctum.guard', ['web']);
            config(['sanctum.guard' => []]);
            try {
                return $next($request);
            } finally {
                config(['sanctum.guard' => $guards]);
            }
        }
        if ($request->is('api/auth/token', 'api/mcp/artisan')) {
            return $next($request);
        }

        return app(EnsureFrontendRequestsAreStateful::class)->handle($request, $next);
    }
}
