<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('legacy_id')->nullable()->index();
            $table->string('legacy_key', 80)->nullable()->unique();
            $table->foreignId('service_request_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 32)->index();
            $table->string('status', 32)->index();
            $table->uuid('group_uuid')->nullable()->index();
            $table->timestamp('hold_expires_at')->nullable()->index();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('appointment_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_slot_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['appointment_id', 'schedule_slot_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_slots');
        Schema::dropIfExists('appointments');
    }
};
