<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoreSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(NotificationTypeSeeder::class);
        foreach (['administrator' => 'Administrador', 'normal' => 'Normal'] as $name => $label) {
            Role::query()->firstOrCreate(['name' => $name], ['display_name' => $label]);
        }
        DB::table('application_revisions')->insertOrIgnore(['name' => 'data', 'version' => 0]);
        DB::table('application_locks')->insertOrIgnore(['name' => 'data']);
    }
}
