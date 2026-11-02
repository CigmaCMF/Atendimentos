<?php

namespace App\Services;

use App\Mail\RequestNotificationMail;
use App\Models\RequestNotification;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

class TestMailService
{
    public function __construct(private EmailPresentationService $presentation) {}

    public function queue(string $recipient, string $subject, string $body, ?array $signature = null): string
    {
        $notification = new RequestNotification([
            'idempotency_key' => (string) Str::uuid(),
            'subject' => $subject,
            'body' => $body,
            'email_signature' => $signature ?? $this->presentation->signature(),
        ]);
        $mail = (new RequestNotificationMail($notification))->to($recipient);
        $job = new SendQueuedMailable($mail);
        $job->tries = 1;
        $job->timeout = 30;

        return (string) Queue::connection('redis')->pushOn('emails', $job);
    }
}
