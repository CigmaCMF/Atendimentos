<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Atribui o perfil «maintenance» (acesso ao painel /maintenance) às pessoas autorizadas. */
class MaintenanceAccessSeeder extends Seeder
{
    /** @var array<string, array{name: string, email: string}> */
    private const USERS = [
        'iosofe' => ['name' => 'Iolanda Sofia Jardim Fernandes', 'email' => 'iolanda.sofia.fernandes@funchal.pt'],
        'cemife' => ['name' => 'Cesar Miguel Baptista Ferreira', 'email' => 'cesar.ferreira@funchal.pt'],
        'odcrpi' => ['name' => 'Odilia Cristina Sousa Pimenta', 'email' => 'odilia.pimenta@funchal.pt'],
    ];

    public function run(): void
    {
        $role = Role::query()->firstOrCreate(['name' => 'maintenance'], ['display_name' => 'Manutenção']);
        foreach (self::USERS as $username => $data) {
            $user = User::query()->firstOrCreate(['username' => $username], $data);
            $user->roles()->syncWithoutDetaching([$role->id]);
        }
    }
}
