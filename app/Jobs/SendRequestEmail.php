<?php

namespace App\Jobs;

use App\Models\RequestNotification;
use App\Services\Notifications\EmailNotificationProcess;
use App\Services\Notifications\NotificationStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendRequestEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public bool $failOnTimeout = true;

    public array $backoff = [60, 300];

    public function __construct(public readonly int $notificationId)
    {
        $this->onConnection('redis')->onQueue('emails')->afterCommit();
    }

    public function handle(EmailNotificationProcess $process): void
    {
        $process->process(RequestNotification::query()->findOrFail($this->notificationId));
    }

    public function tags(): array
    {
        return ['email', 'notification:'.$this->notificationId];
    }

    public function failed(?Throwable $exception): void
    {
        $notification = RequestNotification::query()->find($this->notificationId);
        if ($notification && ! $notification->status->terminal()) {
            $uncertain = $notification->submission_started_at !== null;
            $notification->update(['status' => $uncertain ? NotificationStatus::Pending : NotificationStatus::Failed,
                'completed_at' => $uncertain ? null : now(), 'last_error' => $uncertain ? 'O envio foi interrompido. Confirme a receção antes de reenviar.' : 'O envio de email falhou após as tentativas previstas. Consulte a fila de emails no Horizon.']);
        }
    }
}
