<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([TeamUserSeeder::class, MaintenanceAccessSeeder::class, NotificationAdministratorSeeder::class, EmailTemplateSeeder::class, SmsTemplateSeeder::class]);

        if (app()->environment('local') && config('services.local_test_admin.enabled')) {
            $this->call(LocalTestAdminSeeder::class);
        }
    }
}
