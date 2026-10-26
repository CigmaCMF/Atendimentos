<?php

namespace App\Services\Notifications;

use App\Exceptions\SmsApiException;
use App\Models\RequestNotification;
use App\Services\NotificationStatusService;
use App\Services\SmsApiClient;
use Illuminate\Support\Facades\DB;

class SmsNotificationProcess implements NotificationProcess
{
    public function __construct(private SmsApiClient $client, private NotificationStatusService $statuses) {}

    public function queued(): bool
    {
        return true;
    }

    public function process(RequestNotification $notification): void
    {
        $claimed = DB::transaction(function () use ($notification): bool {
            $current = RequestNotification::query()->lockForUpdate()->findOrFail($notification->id);
            if ($current->submission_started_at || $current->sms_message_id || $current->status->terminal()) {
                return false;
            }
            $current->load(['appointment', 'serviceRequest']);
            if ($current->appointment->deleted_at || $current->appointment->row_version !== $current->appointment_version || $current->serviceRequest->row_version !== $current->request_version) {
                $current->update(['status' => NotificationStatus::Failed, 'completed_at' => now(), 'last_error' => 'O pedido foi alterado antes do envio. Prepare uma nova notificação.']);

                return false;
            }
            $current->update(['submission_started_at' => now(), 'status' => NotificationStatus::Pending]);

            return true;
        }, 3);
        if (! $claimed) {
            return;
        }
        try {
            $message = $this->client->send($notification);
        } catch (SmsApiException $exception) {
            $notification->update([
                'status' => $exception->ambiguous ? NotificationStatus::Pending : NotificationStatus::Failed,
                'last_error' => $exception->getMessage(), 'completed_at' => $exception->ambiguous ? null : now(),
            ]);

            return;
        }
        DB::transaction(function () use ($notification, $message): void {
            $current = RequestNotification::query()->lockForUpdate()->findOrFail($notification->id);
            $current->update(['sms_message_id' => $message['id'], 'submitted_at' => now(), 'status' => NotificationStatus::Waiting]);
            $this->statuses->apply($current, $message['state_id']);
            $this->statuses->reconcile($current);
        }, 3);
    }
}
