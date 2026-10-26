<?php

namespace App\Mail;

use App\Models\RequestNotification;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class RequestNotificationMail extends Mailable
{
    public function __construct(public RequestNotification $notification) {}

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
        return new Content(view: 'emails.request-notification', text: 'emails.request-notification-text');
    }
}
