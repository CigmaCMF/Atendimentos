<?php

namespace App\Services;

use App\Exceptions\EntitiesApiException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class EntitiesApiClient
{
    public function configured(): bool
    {
        return (string) config('services.entities.url') !== ''
            && ($this->usesClientCredentials() ? (string) config('services.entities.token_url') !== '' : (string) config('services.entities.token') !== '');
    }

    public function search(string $nif): array
    {
        if (! $this->configured()) {
            throw new EntitiesApiException('A pesquisa de entidades não está configurada no servidor. Contacte a DSI.', 503);
        }

        try {
            $token = $this->accessToken();
            $response = $this->requestSearch($nif, $token);
            if ($response->status() === 401 && $this->usesClientCredentials()) {
                Cache::forget($this->cacheKey());
                $response = $this->requestSearch($nif, $this->accessToken());
            }
        } catch (ConnectionException) {
            throw new EntitiesApiException('Não foi possível contactar o serviço de Entidades.', 502);
        } catch (LockTimeoutException) {
            throw new EntitiesApiException('A autenticação de Entidades está ocupada. Tente novamente.', 502);
        }

        if ($response->status() === 403 && $response->json('message') === 'Invalid scope(s) provided.') {
            throw new EntitiesApiException('O token de Entidades não tem os âmbitos de acesso necessários. Contacte a DSI.', 502);
        }
        if (! $response->successful()) {
            throw new EntitiesApiException('O serviço de Entidades respondeu com erro HTTP '.$response->status().'.', 502);
        }
        $result = $response->json();
        if (! is_array($result)) {
            throw new EntitiesApiException('O serviço de Entidades devolveu uma resposta inválida.', 502);
        }

        return $result;
    }

    private function usesClientCredentials(): bool
    {
        return (string) config('services.entities.client_id') !== ''
            && (string) config('services.entities.client_secret') !== '';
    }

    private function cacheKey(): string
    {
        return 'entities:access-token:'.hash('sha256', json_encode([
            config('services.entities.token_url'), config('services.entities.client_id'),
            config('services.entities.client_secret'), config('services.entities.scope'),
        ], JSON_THROW_ON_ERROR));
    }

    private function accessToken(): string
    {
        if (! $this->usesClientCredentials()) {
            return (string) config('services.entities.token');
        }
        $key = $this->cacheKey();
        $cached = Cache::get($key);
        if (is_string($cached)) {
            return Crypt::decryptString($cached);
        }

        return Cache::lock($key.':lock', 30)->block(20, function () use ($key): string {
            $cached = Cache::get($key);
            if (is_string($cached)) {
                return Crypt::decryptString($cached);
            }
            $response = Http::acceptJson()->asForm()->withoutRedirecting()->connectTimeout(5)->timeout(15)
                ->post((string) config('services.entities.token_url'), [
                    'grant_type' => 'client_credentials',
                    'client_id' => (string) config('services.entities.client_id'),
                    'client_secret' => (string) config('services.entities.client_secret'),
                    'scope' => (string) config('services.entities.scope', ''),
                ]);
            if (! $response->successful()) {
                throw new EntitiesApiException('A autenticação no serviço de Entidades falhou (HTTP '.$response->status().'). Contacte a DSI.', 502);
            }
            $token = $response->json('access_token');
            $expires = $response->json('expires_in');
            if (! is_string($token) || $token === '' || ! is_numeric($expires) || (int) $expires < 1 || strcasecmp((string) $response->json('token_type', 'Bearer'), 'Bearer') !== 0) {
                throw new EntitiesApiException('O serviço de Entidades devolveu uma autenticação inválida.', 502);
            }
            $ttl = max(1, (int) $expires - min(60, (int) ceil((int) $expires / 10)));
            Cache::put($key, Crypt::encryptString($token), $ttl);

            return $token;
        });
    }

    private function requestSearch(string $nif, string $token): Response
    {
        return Http::acceptJson()->asJson()->withToken($token)->connectTimeout(5)->timeout(15)
            ->post((string) config('services.entities.url'), [
                'scopes' => [['name' => 'editable']],
                'filters' => [['field' => 'identification_number', 'operator' => '=', 'value' => $nif]],
                'search' => ['value' => ''],
                'sort' => [['field' => 'id', 'direction' => 'asc']],
            ]);
    }
}
