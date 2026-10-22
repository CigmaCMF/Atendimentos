<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('legacy_id')->nullable()->unique();
            $table->string('legacy_key', 80)->nullable()->unique();
            $table->date('holiday_date')->unique();
            $table->string('description');
            $table->timestamps();
        });

        Schema::create('schedule_slots', function (Blueprint $table) {
            $table->id();
            $table->date('service_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();
            $table->unique(['service_date', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_slots');
        Schema::dropIfExists('holidays');
    }
};
