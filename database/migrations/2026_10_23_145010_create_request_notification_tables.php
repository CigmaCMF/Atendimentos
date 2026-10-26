<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 80);
            $table->timestamps();
            $table->softDeletes();
        });
        DB::table('notification_types')->insert([
            ['id' => 1, 'code' => 'telefone', 'name' => 'Manual / telefone', 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
            ['id' => 2, 'code' => 'email', 'name' => 'Email', 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => now()],
            ['id' => 3, 'code' => 'sms', 'name' => 'SMS', 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
        ]);
        Schema::create('request_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('appointment_id')->constrained()->restrictOnDelete();
            $table->foreignId('notification_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->uuid('idempotency_key')->unique();
            $table->char('intent_hash', 64);
            $table->string('event_type', 30);
            $table->unsignedInteger('appointment_version');
            $table->unsignedInteger('request_version');
            $table->string('recipient', 255);
            $table->text('body');
            $table->enum('status', ['waiting', 'pending', 'notified', 'failed'])->default('waiting');
            $table->unsignedBigInteger('sms_message_id')->nullable()->unique();
            $table->unsignedTinyInteger('sms_state_id')->nullable();
            $table->dateTime('submission_started_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->index(['service_request_id', 'id']);
            $table->index(['status', 'id']);
        });
        Schema::create('notification_delivery_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('request_notification_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('sms_message_id')->index();
            $table->unsignedTinyInteger('sms_state_id');
            $table->char('event_key', 64)->unique();
            $table->dateTime('received_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_delivery_events');
        Schema::dropIfExists('request_notifications');
        Schema::dropIfExists('notification_types');
    }
};
