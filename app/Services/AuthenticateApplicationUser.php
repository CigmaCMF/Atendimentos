<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AuthenticateApplicationUser
{
    public function authenticate(string $username, string $password): User
    {
        $username = mb_strtolower(trim($username));
        if ($username === config('api-client.inspection_username')) {
            throw ValidationException::withMessages(['username' => 'Utilizador ou palavra-passe inválidos.']);
        }
        $user = User::query()->whereRaw('LOWER(username) = ?', [$username])->first();
        if ($username === 'admin') {
            if (! $user || $user->password === null || ! Hash::check($password, $user->password)) {
                throw ValidationException::withMessages(['username' => 'Utilizador ou palavra-passe inválidos.']);
            }
        } else {
            try {
                $response = Http::acceptJson()->asJson()->timeout(12)->connectTimeout(4)
                    ->withOptions(['verify' => ! config('services.ldap.disable_ssl')])
                    ->post(rtrim(config('services.ldap.url'), '/').'/ldap-connect', ['username' => $username, 'password' => $password]);
            } catch (\Throwable) {
                throw ValidationException::withMessages(['username' => 'Não foi possível contactar o serviço de autenticação. Tente novamente mais tarde.']);
            }
            if (! $response->successful() || trim($response->body(), " \t\n\r\0\x0B\"") !== 'true') {
                throw ValidationException::withMessages(['username' => 'Utilizador ou palavra-passe inválidos.']);
            }
        }
        if (! $user) {
            $user = User::query()->create(['username' => $username, 'name' => $username]);
        }
        if (! $user->active) {
            throw ValidationException::withMessages(['username' => 'Esta conta está inativa. Contacte a administração.']);
        }

        return $user;
    }
}
