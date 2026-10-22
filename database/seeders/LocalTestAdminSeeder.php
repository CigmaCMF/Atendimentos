<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LocalTestAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || ! config('services.local_test_admin.enabled')) {
            $this->command?->warn('Local test admin seeding is disabled.');

            return;
        }

        DB::transaction(function (): void {
            $now = now();
            DB::table('users')->updateOrInsert(
                ['username' => 'admin'],
                [
                    'legacy_id' => 1,
                    'name' => 'Administrador de teste',
                    'email' => 'admin',
                    'active' => true,
                    'password' => Hash::make('123'),
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );

            $userId = DB::table('users')->where('username', 'admin')->value('id');
            DB::table('legacy_roles')->updateOrInsert(
                ['id' => 1],
                ['name' => 'administrator', 'display_name' => 'Administrador', 'updated_at' => $now, 'created_at' => $now],
            );
            DB::table('legacy_user_roles')->insertOrIgnore(['user_id' => $userId, 'legacy_role_id' => 1]);
        });

        $this->command?->info('Local test login ready: admin / 123');
    }
}
