<?php

use App\Http\Middleware\AuthenticateBrowserOrToken;
use App\Http\Middleware\EnsureApiTokenAbility;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->trimStrings(except: [fn (Request $request): bool => $request->is('api/mcp/artisan')]);
        $middleware->convertEmptyStringsToNull(except: [fn (Request $request): bool => $request->is('api/mcp/artisan')]);
        $middleware->api(replace: [EnsureFrontendRequestsAreStateful::class => AuthenticateBrowserOrToken::class]);
        $middleware->alias(['active' => EnsureUserIsActive::class, 'api.ability' => EnsureApiTokenAbility::class]);
        /* quem abre a Gestão de Audiências sem sessão vai para a página de autenticação própria */
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->is('audiencias', 'audiencias/*') ? route('audiencias.login') : ($request->is('atend-guia', 'atend-guia/*') ? route('atend.guia.login') : route('login')));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
