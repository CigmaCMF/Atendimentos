<?php

namespace App\Mail;

use App\Models\RequestNotification;
use App\Services\EmailPresentationService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class RequestNotificationMail extends Mailable
{
    public array $signature = [];

    public function __construct(public RequestNotification $notification)
    {
        $this->signature = $notification->email_signature ?? app(EmailPresentationService::class)->signature();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->notification->subject);
    }

    public function headers(): Headers
    {
        $domain = substr(strrchr((string) config('mail.from.address'), '@') ?: '@localhost', 1);

        return new Headers(messageId: 'cigma-'.$this->notification->idempotency_key.'@'.$domain);
    }

    public function content(): Content
    {
        if ($this->signature === []) {
            $this->signature = $this->notification->email_signature ?? app(EmailPresentationService::class)->signature();
        }

        return new Content(view: 'emails.request-notification', text: 'emails.request-notification-text', with: ['signature' => $this->signature, 'signaturePath' => app(EmailPresentationService::class)->imagePath($this->signature)]);
    }
}
