<?php

namespace App\Services\Notifications;

enum NotificationChannel: string
{
    case Phone = 'telefone';
    case Email = 'email';
    case Sms = 'sms';
}
