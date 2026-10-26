<?php

namespace App\Services\Notifications;

use App\Models\RequestNotification;

class ManualNotificationProcess implements NotificationProcess
{
    public function queued(): bool
    {
        return false;
    }

    public function process(RequestNotification $notification): void
    {
        $notification->update(['status' => NotificationStatus::Notified, 'completed_at' => now()]);
    }
}
