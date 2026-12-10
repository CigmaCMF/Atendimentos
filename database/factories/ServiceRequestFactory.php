<?php

namespace Database\Factories;

use App\Models\ServiceRequest;
use App\Services\RequestNumberService;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceRequest> */
class ServiceRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'request_number' => fn (): string => app(RequestNumberService::class)->next(),
            'request_code' => 'FNC-'.fake()->unique()->numberBetween(100000, 999999).'-26',
            'applicant_name' => fake()->name(), 'nif' => '123456789', 'phone' => '+351910000001',
            'email' => fake()->safeEmail(), 'address' => 'Morada de teste', 'parish' => 'Sé',
            'requested_items' => 'Cadeira', 'submission_channel' => 'staff', 'submitted_at' => now(),
        ];
    }
}
