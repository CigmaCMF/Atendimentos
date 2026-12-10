<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthenticateApplicationUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        return Auth::check() ? redirect()->route('management.create') : view('auth.login');
    }

    /** Página de autenticação própria da Gestão de Audiências e Reunião Pública (mesmas credenciais). */
    public function createAudiencias(): View|RedirectResponse
    {
        return Auth::check() ? redirect()->route('audiencias') : view('auth.login', ['variante' => 'audiencias']);
    }

    /** Página de autenticação própria do ATEND.guia (mesmas credenciais). */
    public function createAtendGuia(): View|RedirectResponse
    {
        return Auth::check() ? redirect()->route('atend.guia') : view('auth.login', ['variante' => 'atend-guia']);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:500'],
        ]);
        $user = app(AuthenticateApplicationUser::class)->authenticate($credentials['username'], $credentials['password']);

        Auth::login($user);
        $request->session()->regenerate();
        DB::table('audit_logs')->insert([
            'actor_user_id' => $user->id,
            'action' => 'auth.login.succeeded',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 2000),
            'metadata' => json_encode(['username' => $user->username]),
            'created_at' => now(),
        ]);

        $destino = (string) $request->input('destino');

        return redirect()->intended($destino === 'audiencias' ? route('audiencias') : ($destino === 'atend-guia' ? route('atend.guia') : route('management.create')));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        DB::table('audit_logs')->insert([
            'actor_user_id' => $user?->id,
            'action' => 'auth.logout',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 2000),
            'created_at' => now(),
        ]);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $destino = (string) $request->input('destino');

        return $destino === 'audiencias' ? redirect()->route('audiencias.login') : ($destino === 'atend-guia' ? redirect()->route('atend.guia.login') : redirect()->route('login'));
    }
}
