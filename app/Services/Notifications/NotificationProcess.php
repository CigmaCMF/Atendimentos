<?php

namespace App\Services\Notifications;

use App\Models\RequestNotification;

interface NotificationProcess
{
    public function queued(): bool;

    public function process(RequestNotification $notification): void;
}
