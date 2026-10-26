<?php

namespace App\Services;

use App\Exceptions\SmsApiException;
use App\Models\RequestNotification;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class SmsApiClient
{
    private function request(): PendingRequest
    {
        $url = rtrim((string) config('services.sms.url'), '/');
        $key = (string) config('services.sms.app_key');
        if ($url === '' || $key === '') {
            throw new SmsApiException('A integração SMS não está configurada. Contacte a DSI.');
        }
        if (config('services.sms.mock_only') && ! in_array(parse_url($url, PHP_URL_HOST), ['sms-api', 'localhost', '127.0.0.1', '::1'], true)) {
            throw new SmsApiException('O modo de testes permite apenas a API SMS local.');
        }

        return Http::baseUrl($url)->acceptJson()->asJson()->withoutRedirecting()
            ->withHeaders(['App-Id' => (string) config('services.sms.app_id'), 'App-Key' => $key])
            ->connectTimeout(5)->timeout(15);
    }

    /** @return array{id: int, state_id: int} */
    public function send(RequestNotification $notification): array
    {
        try {
            $response = $this->request()->post('/v2/machines/messages', [
                'body' => $notification->body, 'number' => $notification->recipient,
                'type_id' => 2, 'context_id' => (int) config('services.sms.context_id'), 'priority_id' => 2,
                'dlr' => 'ALL', 'ttl' => 'TWO_DAYS', 'smart_encode' => true, 'smart_text' => false,
            ]);
        } catch (ConnectionException) {
            throw new SmsApiException('Não foi possível confirmar a submissão à API SMS. Não reenviar sem confirmação.', true);
        }
        if (! $response->successful()) {
            throw new SmsApiException('A API SMS respondeu com erro HTTP '.$response->status().'.',
                $response->serverError() || in_array($response->status(), [408, 429], true));
        }
        $message = $response->json();
        if (! is_array($message) || ! is_int($message['id'] ?? null) || $message['id'] < 1
            || ! is_int($message['state_id'] ?? null) || $message['state_id'] < 1 || $message['state_id'] > 8) {
            throw new SmsApiException('A API SMS devolveu uma confirmação inválida. Não reenviar sem confirmação.', true);
        }

        return ['id' => $message['id'], 'state_id' => $message['state_id']];
    }

    public function subscription(): ?array
    {
        return $this->subscriptionRequest('GET');
    }

    public function configureSubscription(array $details): void
    {
        $this->subscriptionRequest('PUT', $details);
    }

    private function subscriptionRequest(string $method, array $details = []): ?array
    {
        try {
            $response = $this->request()->send($method, '/v1/machines/subscriptions/message-state', $details === [] ? [] : ['json' => $details]);
        } catch (ConnectionException) {
            throw new SmsApiException('Não foi possível contactar a API SMS. Verifique a ligação antes de tentar novamente.');
        }
        if (! $response->successful()) {
            throw new SmsApiException('Não foi possível consultar ou configurar a subscrição SMS (HTTP '.$response->status().').');
        }
        $payload = $response->json();
        if (! is_array($payload) || ! array_key_exists('data', $payload)
            || ($payload['data'] !== null && (! is_array($payload['data']) || ! is_int($payload['data']['id'] ?? null)))) {
            throw new SmsApiException('A API SMS devolveu uma subscrição inválida.');
        }

        return $payload['data'];
    }

    /** @return list<array{id: int, state_id: int}> */
    public function states(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        try {
            $response = $this->request()->get('/v1/machines/messages', [
                'filters' => implode(' or ', array_map(fn (int $id): string => 'messages.id eq '.$id, $ids)), 'size' => 100,
            ]);
        } catch (ConnectionException) {
            throw new SmsApiException('Não foi possível consultar os estados na API SMS.');
        }
        if (! $response->successful() || ! is_array($response->json('data'))) {
            throw new SmsApiException('Não foi possível consultar os estados na API SMS.');
        }

        return array_map(fn (array $row): array => ['id' => $row['id'], 'state_id' => $row['state_id']], array_values(array_filter($response->json('data'), fn ($row): bool => is_array($row) && is_int($row['id'] ?? null) && in_array($row['id'], $ids, true)
            && is_int($row['state_id'] ?? null) && $row['state_id'] >= 1 && $row['state_id'] <= 8)));
    }
}
