<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SetAdminPassword extends Command
{
    protected $signature = 'admin:password';

    protected $description = 'Define a palavra-passe da conta admin independente do LDAP.';

    public function handle(): int
    {
        $password = $this->secret('Nova palavra-passe da conta admin');
        if (! is_string($password) || $password === '' || mb_strlen($password) > 500) {
            $this->error('Indique uma palavra-passe entre 1 e 500 caracteres.');

            return self::FAILURE;
        }
        if ($this->secret('Confirme a palavra-passe') !== $password) {
            $this->error('As palavras-passe não coincidem.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($password): void {
            $role = Role::query()->firstOrCreate(['name' => 'administrator'], ['display_name' => 'Administrador']);
            $user = User::query()->firstOrCreate(['username' => 'admin'], ['name' => 'Administrador', 'email' => 'admin']);
            $user->password = $password;
            $user->active = true;
            $user->save();
            $user->roles()->syncWithoutDetaching([$role->id]);
            DB::table('audit_logs')->insert([
                'action' => 'auth.admin.password_reset',
                'metadata' => json_encode(['user_id' => $user->id, 'source' => 'console']),
                'created_at' => now(),
            ]);
        });
        $this->info('Conta admin pronta para autenticação local, independente do LDAP.');

        return self::SUCCESS;
    }
}
