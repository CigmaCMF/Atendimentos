<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateMcpArtisan
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('mcp-artisan.enabled'), 404, 'MCP Artisan access is disabled.');
        $expected = (string) config('mcp-artisan.token');
        abort_if(strlen($expected) < 32, 503, 'Configure a dedicated MCP_ARTISAN_TOKEN with at least 32 characters.');
        $limiter = new RateLimiter(Cache::store(config('mcp-artisan.control_store')));
        $key = 'mcp-artisan:'.hash('sha256', (string) $request->ip());
        abort_if($limiter->tooManyAttempts($key, 10), 429, 'MCP Artisan rate limit exceeded.');
        $limiter->hit($key, 60);
        abort_unless(hash_equals($expected, (string) $request->bearerToken()), 401, 'Invalid MCP Artisan credential.');

        return $next($request);
    }
}
