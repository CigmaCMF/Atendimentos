<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        return Auth::check() ? redirect('/') : view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:500'],
        ]);
        $username = trim($credentials['username']);

        $user = User::query()->whereRaw('LOWER(username) = ?', [mb_strtolower($username)])->first();
        if (mb_strtolower($username) === 'admin') {
            if (! $user || $user->password === null || ! Hash::check($credentials['password'], $user->password)) {
                return back()->withInput($request->only('username'))->withErrors([
                    'username' => 'Utilizador ou palavra-passe inválidos.',
                ]);
            }
        } else {
            try {
                $response = Http::acceptJson()
                    ->asJson()
                    ->timeout(12)
                    ->connectTimeout(4)
                    ->withOptions(['verify' => ! config('services.ldap.disable_ssl')])
                    ->post(rtrim(config('services.ldap.url'), '/').'/ldap-connect', [
                        'username' => $username,
                        'password' => $credentials['password'],
                    ]);
            } catch (\Throwable) {
                return back()->withInput($request->only('username'))->withErrors([
                    'username' => 'Não foi possível contactar o serviço de autenticação. Tente novamente mais tarde.',
                ]);
            }

            if (! $response->successful() || trim($response->body(), " \t\n\r\0\x0B\"") !== 'true') {
                return back()->withInput($request->only('username'))->withErrors([
                    'username' => 'Utilizador ou palavra-passe inválidos.',
                ]);
            }
        }

        if (! $user) {
            $user = new User;
            $user->username = $username;
            $user->name = $username;
            $user->save();
        }

        if (! $user->active) {
            return back()->withInput($request->only('username'))->withErrors([
                'username' => 'Esta conta está inativa. Contacte a administração.',
            ]);
        }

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

        return redirect()->intended('/');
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

        return redirect()->route('login');
    }
}
