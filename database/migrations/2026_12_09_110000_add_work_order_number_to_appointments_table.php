<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * N.º da Ordem de Trabalho, indicado ao validar o serviço como efetuado («Sim») na Agenda.
     */
    public function up(): void
    {
        if (Schema::hasColumn('appointments', 'work_order_number')) {
            return;
        }
        Schema::table('appointments', function (Blueprint $table): void {
            $table->string('work_order_number', 40)->nullable()->after('closure_code');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('appointments', 'work_order_number')) {
            return;
        }
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn('work_order_number');
        });
    }
};
