<?php

namespace App\Services\Notifications;

use App\Mail\RequestNotificationMail;
use App\Models\RequestNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailNotificationProcess implements NotificationProcess
{
    public function queued(): bool
    {
        return true;
    }

    public function process(RequestNotification $notification): void
    {
        $claimed = DB::transaction(function () use ($notification): bool {
            $current = RequestNotification::query()->lockForUpdate()->with(['appointment', 'serviceRequest'])->findOrFail($notification->id);
            if ($current->submission_started_at || $current->status === NotificationStatus::Notified) {
                return false;
            }
            if (! User::query()->find($current->created_by_user_id)?->active) {
                $current->update(['status' => NotificationStatus::Failed, 'completed_at' => now(), 'last_error' => 'O utilizador deixou de ter permissão para enviar emails.']);

                return false;
            }
            if ($current->appointment->deleted_at || $current->appointment->row_version !== $current->appointment_version || $current->serviceRequest->row_version !== $current->request_version) {
                $current->update(['status' => NotificationStatus::Failed, 'completed_at' => now(), 'last_error' => 'O pedido foi alterado antes do envio. Prepare uma nova notificação.']);

                return false;
            }
            $recipient = app()->isLocal() ? config('mail.test_recipient') : $current->recipient;
            if (! is_string($recipient) || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                $current->update(['status' => NotificationStatus::Failed, 'completed_at' => now(), 'last_error' => 'Configure MAIL_TESTS com um endereço de teste válido antes de enviar emails locais.']);

                return false;
            }
            $current->mail_recipient = $recipient;
            $current->update(['submission_started_at' => now(), 'status' => NotificationStatus::Pending, 'completed_at' => null, 'last_error' => null]);

            return true;
        }, 3);
        if (! $claimed) {
            return;
        }
        $notification->refresh();
        try {
            $sent = Mail::to($notification->mail_recipient)->send(new RequestNotificationMail($notification));
        } catch (Throwable $exception) {
            $notification->update(['status' => NotificationStatus::Waiting, 'submission_started_at' => null, 'last_error' => 'Não foi possível enviar o email. A fila irá tentar novamente.']);
            throw $exception;
        }
        $notification->update(['status' => NotificationStatus::Notified, 'submitted_at' => now(), 'completed_at' => now(), 'mail_message_id' => $sent?->getMessageId(), 'last_error' => null]);
    }
}
