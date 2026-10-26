<?php

namespace App\Services;

use App\Exceptions\SmsApiException;
use Illuminate\Support\Str;

class SmsSubscriptionService
{
    public function __construct(private SmsApiClient $client) {}

    private function expected(): array
    {
        $url = (string) config('services.sms.webhook_url');
        $token = (string) config('services.sms.webhook_token');
        if (! Str::isUrl($url, config('services.sms.mock_only') ? ['http', 'https'] : ['https']) || $token === ''
            || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_FRAGMENT) !== null
            || parse_url($url, PHP_URL_QUERY) !== null) {
            throw new SmsApiException('Configure SMS_WEBHOOK_URL e SMS_WEBHOOK_TOKEN no servidor antes de ativar a sincronização.');
        }

        return ['endpoint' => $url, 'authorization' => 'Bearer '.$token];
    }

    public function status(): array
    {
        $expected = $this->expected();
        $registered = $this->client->subscription();
        $issues = [];
        if ($registered === null) {
            $issues[] = 'A aplicação não tem uma subscrição de estados de mensagens.';
        } else {
            if ((int) ($registered['type_id'] ?? 0) !== 1) {
                $issues[] = 'A subscrição não corresponde a estados de mensagens.';
            }
            if (($registered['endpoint'] ?? null) !== $expected['endpoint']) {
                $issues[] = 'O endereço do webhook não corresponde ao configurado neste servidor.';
            }
            if (! hash_equals(hash('sha256', $expected['authorization']), (string) ($registered['authorization_fingerprint'] ?? ''))) {
                $issues[] = 'A autenticação do webhook não corresponde à configurada neste servidor.';
            }
            if ((int) ($registered['state_id'] ?? 0) !== 1) {
                $issues[] = 'A subscrição está inativa na API SMS.';
            }
        }

        return [
            'active' => $issues === [], 'issues' => $issues,
            'expected' => ['endpoint' => $expected['endpoint'], 'app_id' => (int) config('services.sms.app_id'), 'type' => 'Estados de mensagens'],
            'subscription' => $registered === null ? null : array_intersect_key($registered, array_flip(['id', 'name', 'endpoint', 'state_id', 'type_id'])),
        ];
    }

    public function activate(): array
    {
        $expected = $this->expected();
        $this->client->configureSubscription($expected);

        return $this->status();
    }
}
