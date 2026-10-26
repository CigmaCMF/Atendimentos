<?php

namespace Database\Seeders;

use App\Models\NotificationType;
use Illuminate\Database\Seeder;

class NotificationTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['telefone' => 'Manual / telefone', 'email' => 'Email', 'sms' => 'SMS'] as $code => $name) {
            NotificationType::withTrashed()->firstOrCreate(['code' => $code], ['name' => $name, 'deleted_at' => null]);
        }
    }
}
