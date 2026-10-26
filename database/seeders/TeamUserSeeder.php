<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TeamUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CoreSeeder::class);
        $users = json_decode(file_get_contents(database_path('seeders/data/team-users.json')), true, flags: JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($users): void {
            foreach ($users as $record) {
                $user = User::query()->firstOrCreate(['username' => $record['username']], [
                    'name' => $record['name'], 'email' => $record['email'],
                ]);
                $user->roles()->syncWithoutDetaching(Role::query()->whereIn('name', $record['roles'])->pluck('id'));
            }
        });
    }
}
