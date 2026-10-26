<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LocalTestAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || ! config('services.local_test_admin.enabled')) {
            $this->command?->warn('Local test admin seeding is disabled.');

            return;
        }
        $this->call(CoreSeeder::class);
        DB::transaction(function (): void {
            $user = User::query()->updateOrCreate(['username' => 'admin'], [
                'name' => 'Administrador de teste', 'email' => 'admin', 'password' => '123',
            ]);
            $user->active = true;
            $user->save();
            $user->roles()->syncWithoutDetaching(Role::query()->where('name', 'administrator')->pluck('id'));
        });
        $this->command?->info('Local test login ready: admin / 123');
    }
}
