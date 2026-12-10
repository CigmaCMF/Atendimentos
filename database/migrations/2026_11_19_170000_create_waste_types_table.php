<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Lista inicial de resíduos (objetos volumosos habitualmente pedidos); a equipa acrescenta outros no formulário. */
    private const INITIAL = [
        'Sofá', 'Sofá-cama', 'Cadeirão / poltrona', 'Cadeira', 'Mesa', 'Mesa de cabeceira', 'Colchão de casal', 'Colchão de solteiro',
        'Estrado / base de cama', 'Cama (estrutura)', 'Berço', 'Roupeiro', 'Cómoda', 'Armário', 'Estante', 'Móvel de TV', 'Secretária',
        'Frigorífico', 'Arca congeladora', 'Máquina de lavar roupa', 'Máquina de lavar loiça', 'Máquina de secar roupa', 'Fogão', 'Forno',
        'Micro-ondas', 'Esquentador', 'Termoacumulador', 'Televisor', 'Computador / monitor', 'Ar condicionado', 'Bicicleta',
        'Carrinho de bebé', 'Tapete', 'Porta', 'Madeiras / paletes (máx. 1,1 m³)',
    ];

    public function up(): void
    {
        Schema::create('waste_types', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 80)->unique();
            $table->string('name', 120)->unique();
            $table->unsignedInteger('row_version')->default(1);
            $table->timestamps();
        });
        $now = now();
        DB::table('waste_types')->insert(array_map(fn (string $name): array => [
            'public_id' => (string) Str::uuid(), 'name' => $name, 'row_version' => 1, 'created_at' => $now, 'updated_at' => $now,
        ], self::INITIAL));
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_types');
    }
};
