<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Canal de receção do pedido (telefone, presencial, Funchal Alerta…), escolhido de uma lista
     * definida pelos administradores em Dados e configuração.
     */
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->string('reception_channel', 60)->nullable()->after('request_code');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->dropColumn('reception_channel');
        });
    }
};
