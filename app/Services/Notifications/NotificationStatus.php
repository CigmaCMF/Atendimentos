<?php

namespace App\Services\Notifications;

enum NotificationStatus: string
{
    case Waiting = 'waiting';
    case Pending = 'pending';
    case Notified = 'notified';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Aguarda envio',
            self::Pending => 'Pendente',
            self::Notified => 'Notificado',
            self::Failed => 'Falhou',
        };
    }

    public function terminal(): bool
    {
        return in_array($this, [self::Notified, self::Failed], true);
    }

    public static function fromSms(int $state): ?self
    {
        return match ($state) {
            5, 8 => self::Waiting,
            1, 4, 7 => self::Pending,
            2 => self::Notified,
            3, 6 => self::Failed,
            default => null,
        };
    }
}
