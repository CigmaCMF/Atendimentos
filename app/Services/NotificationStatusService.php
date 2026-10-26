<?php

namespace App\Services;

use App\Models\NotificationDeliveryEvent;
use App\Models\RequestNotification;
use App\Services\Notifications\NotificationStatus;
use Illuminate\Support\Facades\DB;

class NotificationStatusService
{
    public function receive(int $messageId, int $state): void
    {
        DB::transaction(function () use ($messageId, $state): void {
            $event = NotificationDeliveryEvent::query()->firstOrCreate(
                ['event_key' => hash('sha256', config('services.sms.app_id').':'.$messageId.':'.$state)],
                ['sms_message_id' => $messageId, 'sms_state_id' => $state, 'received_at' => now()],
            );
            $notification = RequestNotification::query()->where('sms_message_id', $messageId)->lockForUpdate()->first();
            if ($notification) {
                $event->update(['request_notification_id' => $notification->id]);
                $this->apply($notification, $state);
            }
        }, 3);
    }

    public function reconcile(RequestNotification $notification): void
    {
        DB::transaction(function () use ($notification): void {
            $current = RequestNotification::query()->lockForUpdate()->findOrFail($notification->id);
            $events = NotificationDeliveryEvent::query()->where('sms_message_id', $current->sms_message_id)->orderBy('id')->get();
            foreach ($events as $event) {
                $event->update(['request_notification_id' => $current->id]);
                $this->apply($current, $event->sms_state_id);
            }
        }, 3);
    }

    public function apply(RequestNotification $notification, int $state): void
    {
        $target = NotificationStatus::fromSms($state);
        if ($target === null || $notification->status->terminal()
            || ($notification->status === NotificationStatus::Pending && $target === NotificationStatus::Waiting)) {
            return;
        }
        $notification->update([
            'status' => $target, 'sms_state_id' => $state,
            'completed_at' => $target->terminal() ? now() : null,
            'last_error' => match ($target) {
                NotificationStatus::Failed => 'A API SMS comunicou uma falha de envio ou entrega.',
                default => $state === 7 ? 'Resultado de submissão desconhecido. Não reenviar sem confirmação.' : null,
            },
        ]);
    }
}
