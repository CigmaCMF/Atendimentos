<?php

namespace App\Console\Commands;

use App\Mail\RequestNotificationMail;
use App\Models\RequestNotification;
use Illuminate\Console\Command;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

class TestMailDelivery extends Command
{
    protected $signature = 'mail:test';

    protected $description = 'Envia um email sintético pelo Horizon, exclusivamente para MAIL_TESTS.';

    public function handle(): int
    {
        $recipient = config('mail.test_recipient');
        if (! is_string($recipient) || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error('Configure MAIL_TESTS com um endereço de teste válido.');

            return self::FAILURE;
        }
        $notification = new RequestNotification([
            'idempotency_key' => (string) Str::uuid(),
            'subject' => '[TESTE CIGMA] Validação do correio interno',
            'body' => '<p>Esta é uma mensagem de teste da aplicação CIGMA · Remoções a Pedido.</p><p>Valida o processamento pelo Horizon, a ligação ao servidor de correio interno e as imagens do cabeçalho e rodapé.</p><p><strong>Não corresponde a um pedido real e não exige qualquer ação.</strong></p>',
        ]);
        $mail = (new RequestNotificationMail($notification))->to($recipient);
        $job = new SendQueuedMailable($mail);
        $job->tries = 1;
        $job->timeout = 30;
        $id = Queue::connection('redis')->pushOn('emails', $job);
        $this->info('Email de teste colocado na fila para '.$recipient.'. Identificador: '.$id);

        return self::SUCCESS;
    }
}
