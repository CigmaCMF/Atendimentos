<?php

namespace App\Services\Notifications;

class NotificationProcessFactory
{
    public function __construct(private ManualNotificationProcess $manual, private SmsNotificationProcess $sms, private EmailNotificationProcess $email) {}

    public function make(NotificationChannel $channel): NotificationProcess
    {
        return match ($channel) {
            NotificationChannel::Phone => $this->manual,
            NotificationChannel::Email => $this->email,
            NotificationChannel::Sms => $this->sms,
        };
    }
}
