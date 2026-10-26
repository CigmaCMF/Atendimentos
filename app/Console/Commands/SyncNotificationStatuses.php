<?php

namespace App\Console\Commands;

use App\Exceptions\SmsApiException;
use App\Models\RequestNotification;
use App\Services\NotificationStatusService;
use App\Services\SmsApiClient;
use Illuminate\Console\Command;

class SyncNotificationStatuses extends Command
{
    protected $signature = 'notifications:sync';

    protected $description = 'Atualiza os estados de notificações SMS ainda em curso.';

    public function handle(SmsApiClient $client, NotificationStatusService $statuses): int
    {
        try {
            RequestNotification::query()->whereIn('status', ['waiting', 'pending'])->whereNotNull('sms_message_id')
                ->orderBy('id')->chunkById(50, function ($notifications) use ($client, $statuses): void {
                    foreach ($client->states($notifications->pluck('sms_message_id')->all()) as $message) {
                        $statuses->receive($message['id'], $message['state_id']);
                    }
                });
        } catch (SmsApiException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
