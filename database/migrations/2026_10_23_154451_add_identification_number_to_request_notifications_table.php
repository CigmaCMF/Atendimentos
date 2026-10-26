<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('request_notifications', function (Blueprint $table): void {
            $table->string('identification_number', 32)->nullable();
            $table->index(['identification_number', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('request_notifications', function (Blueprint $table): void {
            $table->dropIndex(['identification_number', 'id']);
            $table->dropColumn('identification_number');
        });
    }
};
