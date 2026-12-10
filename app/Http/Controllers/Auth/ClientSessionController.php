<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ApplicationDataService;
use App\Services\AuthenticateApplicationUser;
use App\Services\EntitiesApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class ClientSessionController extends Controller
{
    public function store(Request $request, AuthenticateApplicationUser $authenticator, ApplicationDataService $data): JsonResponse
    {
        $credentials = $request->validate(['username' => ['required', 'string', 'max:100'], 'password' => ['required', 'string', 'max:500']]);
        $user = $authenticator->authenticate($credentials['username'], $credentials['password']);
        $expiresAt = now()->addMinutes((int) config('api-client.token_minutes'));
        $token = $user->createToken('static-client', ['app:access'], $expiresAt);
        $data->audit($user, 'auth.login.succeeded', ['mode' => 'api-token', 'token_id' => $token->accessToken->id]);

        return response()->json(['token' => $token->plainTextToken, 'expires_at' => $expiresAt->toIso8601String(), ...$this->profile($user)], 201)
            ->header('Cache-Control', 'no-store');
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->profile($request->user()))->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, ApplicationDataService $data): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken, 403, 'Use o logout da sessão web.');
        $data->audit($request->user(), 'auth.logout', ['mode' => 'api-token', 'token_id' => $token->id]);
        $token->delete();

        return response()->json(['message' => 'Sessão terminada.'])->header('Cache-Control', 'no-store');
    }

    private function profile(User $user): array
    {
        return ['user' => $user->applicationProfile(), 'entities' => ['url' => config('services.entities.url'), 'configured' => app(EntitiesApiClient::class)->configured()]];
    }
}
