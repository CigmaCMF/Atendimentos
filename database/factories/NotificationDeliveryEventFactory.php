<?php

namespace Database\Factories;

use App\Models\NotificationDeliveryEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<NotificationDeliveryEvent> */
class NotificationDeliveryEventFactory extends Factory
{
    public function definition(): array
    {
        return ['sms_message_id' => 100, 'sms_state_id' => 2, 'event_key' => hash('sha256', Str::random()), 'received_at' => now()];
    }
}
