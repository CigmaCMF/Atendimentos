<?php

namespace App\Jobs;

use App\Models\RequestNotification;
use App\Services\Notifications\NotificationProcessFactory;
use App\Services\Notifications\NotificationStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendRequestNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(public readonly int $notificationId)
    {
        $this->onConnection('redis')->onQueue('notifications')->afterCommit();
    }

    public function handle(NotificationProcessFactory $factory): void
    {
        $notification = RequestNotification::query()->with('type')->findOrFail($this->notificationId);
        $factory->make($notification->type->code)->process($notification);
    }

    public function failed(?Throwable $exception): void
    {
        $notification = RequestNotification::query()->find($this->notificationId);
        if ($notification && ! $notification->status->terminal()) {
            $notification->update([
                'status' => $notification->submission_started_at ? NotificationStatus::Pending : NotificationStatus::Failed,
                'last_error' => 'O processamento foi interrompido. Confirme o estado antes de reenviar.',
            ]);
        }
    }
}
