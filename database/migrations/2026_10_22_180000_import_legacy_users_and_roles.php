<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Imported account metadata; passwords remain LDAP-managed. */
    private const USERS = [
        [35, 'Ana Sofia Barros de Freitas', 'anbafr', 'sofia.freitas@funchal.pt', [2], '2026-07-02T15:33:39Z'],
        [34, 'Beatriz José Lopes Pereira', 'pabejope', 'parceiro-beatriz.lopes@funchal.pt', [2], '2026-07-02T15:33:14Z'],
        [33, 'Monica Carlota Fernandes Ferreira', 'pamocafe', 'parceiro-monica.ferreira@funchal.pt', [2], '2026-07-02T15:32:38Z'],
        [28, 'Miguel Angelo Vieira Santos', 'pamiansa', 'parceiro-miguel.santos@funchal.pt', [1], '2026-07-02T13:34:19Z'],
        [27, 'Sonia Carina Santos Fernandes', 'socafe', 'sonia.fernandes@funchal.pt', [2], '2026-06-15T09:26:58Z'],
        [26, 'Silvio dos Santos Camara', 'sisaca', 'silvio.camara@funchal.pt', [2], '2026-04-28T08:10:59Z'],
        [25, 'Carlos Nuno Vieira de Sousa', 'canuso', 'nuno.sousa@funchal.pt', [2], '2026-04-28T08:10:50Z'],
        [24, 'Ana Paula Pereira Jardim Sousa', 'paanpaso', 'parceiro-ana.sousa@funchal.pt', [2], '2025-09-25T10:07:35Z'],
        [23, 'Danny William Freitas Nascimento', 'padawina', 'parceiro-danny.nascimento@funchal.pt', [2], '2025-09-25T10:06:09Z'],
        [22, 'Nuno Filipe Sousa Silva', 'nufisi', 'nuno.silva@funchal.pt', [2], '2025-07-18T16:20:48Z'],
        [21, 'Luis Filipe Santos Freitas', 'lufifr1', 'luis.freitas1@funchal.pt', [2], '2025-07-18T16:20:10Z'],
        [19, 'Carlos Eduardo Perestrelo Gouveia', 'caedgo', 'eduardo.gouveia@funchal.pt', [1], '2022-07-27T15:17:42Z'],
        [18, 'Odilia Cristina Sousa Pimenta', 'odcrpi', 'odilia.pimenta@cm-funchal.pt', [2], '2021-10-28T08:12:58Z'],
        [17, 'Leonardo Humberto Vieira Fernandes', 'lehufe', 'leonardo.fernandes@cm-funchal.pt', [2], '2021-08-09T13:17:56Z'],
        [16, 'Yennifer Adriana de Freitas Vasquez', 'yeadva', 'yennifer.vasquez@cm-funchal.pt', [2], '2021-08-09T13:17:45Z'],
        [15, 'Ricardo Jose Figueira Silva Branco', 'rijobr', 'ricardo.branco@cm-funchal.pt', [2], '2021-08-09T13:17:31Z'],
        [14, 'Iolanda Sofia Jardim Fernandes', 'iosofe', 'iolanda.sofia.fernandes@cm-funchal.pt', [2], '2021-08-09T13:17:21Z'],
        [13, 'Maria Filomena Luz Delgado', 'mafide', 'maria.filomena.delgado@cm-funchal.pt', [2], '2021-08-09T13:17:10Z'],
        [12, 'Jessica Catarina Canha Giestas', 'jecagi', 'jessica.giestas@cm-funchal.pt', [2], '2021-08-09T13:16:57Z'],
        [11, 'Ruben Jose Correia Santos', 'parujosa', 'parceiro-ruben.santos@cm-funchal.pt', [2], '2021-08-09T13:14:42Z'],
        [10, 'Ana Margarida de Freitas Marrafa', 'paanmama', 'parceiro-ana.marrafa@cm-funchal.pt', [2], '2021-08-09T13:14:28Z'],
        [9, 'Carolina Antonela Pereira dos Santos', 'pacapesa', 'parceiro-carolina.santos@cm-funchal.pt', [2], '2021-08-09T13:14:15Z'],
        [8, 'Nuno Miguel Camboias Pimenta', 'numipi', 'nuno.pimenta@cm-funchal.pt', [2], '2021-08-09T13:09:56Z'],
        [7, 'Joao Miguel Figueira Gomes', 'jomigo', 'joao.gomes@cm-funchal.pt', [1], '2021-08-03T13:14:11Z'],
        [6, 'Cesar Martim Aguiar Baptista Rosa', 'cemaro', 'cesar.rosa@cm-funchal.pt', [1, 2], '2021-07-30T09:55:32Z'],
        [20, 'Guilherme Duarte Ramos Neves', 'gudune', 'guilherme@cm-funchal.pt', [1], '2021-07-30T09:55:32Z'],
        [5, 'Roberto Bruno Freitas Ferreira', 'robrfe', 'roberto.ferreira@cm-funchal.pt', [2], '2021-07-21T15:07:19Z'],
        [4, 'Magno Jose Gomes Andrade', 'majoan', 'magno.andrade@cm-funchal.pt', [1], '2021-07-21T09:27:33Z'],
        [3, 'Joao Abreu Fernandes', 'joabfe', 'joao.fernandes@cm-funchal.pt', [1], '2021-07-20T15:26:41Z'],
        [2, 'Cesar Miguel Baptista Ferreira', 'cemife', 'cesar.ferreira@cm-funchal.pt', [2], '2021-07-16T09:23:55Z'],
        [1, 'Administrador', 'admin', 'admin', [1], '2021-07-16T09:02:09Z'],
    ];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('legacy_id')->nullable()->unique()->after('id');
            $table->boolean('active')->default(true)->after('username');
        });

        Schema::create('legacy_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('name')->unique();
            $table->string('display_name');
            $table->timestamps();
        });

        Schema::create('legacy_user_roles', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('legacy_role_id')->constrained('legacy_roles')->cascadeOnDelete();
            $table->primary(['user_id', 'legacy_role_id']);
        });

        $now = now();
        foreach ([
            1 => ['name' => 'administrator', 'display_name' => 'Administrador'],
            2 => ['name' => 'normal', 'display_name' => 'Normal'],
        ] as $id => $role) {
            DB::table('legacy_roles')->updateOrInsert(['id' => $id], [...$role, 'updated_at' => $now, 'created_at' => $now]);
        }

        foreach (self::USERS as [$legacyId, $name, $username, $email, $roles, $createdAt]) {
            $existing = DB::table('users')->where('legacy_id', $legacyId)->orWhere('username', $username)->first();
            $values = [
                'legacy_id' => $legacyId,
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'active' => true,
                'updated_at' => $now,
            ];

            if ($existing) {
                DB::table('users')->where('id', $existing->id)->update($values);
                $userId = (int) $existing->id;
            } else {
                $userId = (int) DB::table('users')->insertGetId($values + [
                    'password' => Hash::make(Str::random(64)),
                    'created_at' => CarbonImmutable::parse($createdAt)->utc()->toDateTimeString(),
                ]);
            }

            DB::table('legacy_user_roles')->where('user_id', $userId)->delete();
            foreach ($roles as $roleId) {
                DB::table('legacy_user_roles')->insert(['user_id' => $userId, 'legacy_role_id' => $roleId]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::USERS as [$legacyId]) {
            $userId = DB::table('users')->where('legacy_id', $legacyId)->value('id');
            if ($userId) {
                DB::table('legacy_user_roles')->where('user_id', $userId)->delete();
                DB::table('users')->where('id', $userId)->delete();
            }
        }

        Schema::dropIfExists('legacy_user_roles');
        Schema::dropIfExists('legacy_roles');
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['legacy_id']);
            $table->dropColumn(['legacy_id', 'active']);
        });
    }
};
