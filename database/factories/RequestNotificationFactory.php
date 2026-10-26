<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\RequestNotification;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Notifications\NotificationStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** @extends Factory<RequestNotification> */
class RequestNotificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_request_id' => ServiceRequest::factory(),
            'appointment_id' => function (array $attributes): int {
                $date = now()->addWeek()->toDateString();
                DB::table('service_days')->insertOrIgnore(['date' => $date]);

                return Appointment::query()->create([
                    'service_request_id' => $attributes['service_request_id'], 'public_id' => (string) Str::uuid(),
                    'service_date' => $date, 'starts_at' => '08:00:00', 'ends_at' => '09:00:00', 'type' => 'collection', 'status' => 'confirmed',
                ])->id;
            },
            'notification_type_id' => 1, 'created_by_user_id' => User::factory(),
            'idempotency_key' => (string) Str::uuid(), 'intent_hash' => hash('sha256', Str::random()),
            'event_type' => 'information', 'recipient' => '+351910000001', 'body' => 'Contacto manual de teste',
            'status' => NotificationStatus::Notified, 'completed_at' => now(),
            'appointment_version' => 1, 'request_version' => 1,
        ];
    }

    public function sms(): static
    {
        return $this->state(fn (): array => [
            'notification_type_id' => 3, 'status' => NotificationStatus::Waiting, 'completed_at' => null,
        ]);
    }
}
