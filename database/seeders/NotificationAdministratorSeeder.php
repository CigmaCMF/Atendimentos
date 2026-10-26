<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class NotificationAdministratorSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::query()->firstOrCreate(['name' => 'administrator'], ['display_name' => 'Administrador']);
        $records = json_decode(file_get_contents(database_path('seeders/data/team-users.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($records as $record) {
            if (in_array($record['username'], config('notifications.email_administrators'), true)) {
                $user = User::query()->firstOrCreate(['username' => $record['username']], ['name' => $record['name'], 'email' => $record['email']]);
                $user->roles()->syncWithoutDetaching([$role->id]);
            }
        }
    }
}
