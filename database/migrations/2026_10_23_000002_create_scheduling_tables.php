<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_days', function (Blueprint $table) {
            $table->date('date')->primary();
        });
        Schema::create('booking_groups', function (Blueprint $table) {
            $table->string('id', 80)->primary();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
        });
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code', 80)->index();
            $table->string('applicant_name');
            $table->string('nif', 32)->nullable()->index();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('parish', 120)->nullable();
            $table->text('requested_items')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->enum('submission_channel', ['public', 'staff', 'imported']);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('row_version')->default(1);
            $table->unsignedInteger('imported_version')->nullable();
            $table->timestamps();
        });
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 80)->unique();
            $table->foreignId('service_request_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('service_date');
            $table->foreign('service_date')->references('date')->on('service_days')->restrictOnDelete();
            $table->time('starts_at');
            $table->time('ends_at');
            $table->enum('type', ['collection', 'hold', 'reservation', 'tolerance', 'blocked']);
            $table->enum('status', ['held', 'reserved', 'confirmed', 'completed', 'not_completed', 'cancelled', 'expired']);
            $table->enum('cancellation_type', ['citizen', 'department', 'other'])->nullable();
            $table->text('resolution_reason')->nullable();
            $table->string('closure_code', 80)->nullable();
            $table->dateTime('registered_at')->nullable();
            $table->dateTime('hold_expires_at')->nullable();
            $table->string('session_key', 80)->nullable();
            $table->string('booking_group_id', 80)->nullable();
            $table->foreign('booking_group_id')->references('id')->on('booking_groups')->restrictOnDelete();
            $table->boolean('is_bank')->default(false);
            $table->string('exception_reason', 1000)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('row_version')->default(1);
            $table->unsignedInteger('imported_version')->nullable();
            $table->boolean('imported_from_access')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['service_date', 'starts_at', 'ends_at']);
            $table->index(['type', 'status', 'service_date']);
        });
        Schema::create('appointment_edit_locks', function (Blueprint $table) {
            $table->foreignId('appointment_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('session_key', 80);
            $table->dateTime('expires_at');
        });
        Schema::create('appointment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('event_type', 50);
            $table->text('message');
            $table->dateTime('occurred_at');
            $table->index(['appointment_id', 'id']);
        });
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 80)->unique();
            $table->date('holiday_date')->unique();
            $table->string('description');
            $table->unsignedInteger('row_version')->default(1);
            $table->unsignedInteger('imported_version')->nullable();
            $table->timestamps();
        });
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE appointments ADD CONSTRAINT appointments_time_range CHECK (starts_at >= '08:00:00' AND ends_at <= '14:00:00' AND starts_at < ends_at AND MINUTE(starts_at) = 0 AND MINUTE(ends_at) = 0 AND SECOND(starts_at) = 0 AND SECOND(ends_at) = 0)");
            DB::statement("ALTER TABLE appointments ADD CONSTRAINT appointments_request_type CHECK ((type = 'collection' AND service_request_id IS NOT NULL) OR (type <> 'collection' AND service_request_id IS NULL))");
            DB::statement("ALTER TABLE appointments ADD CONSTRAINT appointments_state CHECK ((type = 'collection' AND status IN ('confirmed', 'completed', 'not_completed', 'cancelled')) OR (type = 'hold' AND status IN ('held', 'expired')) OR (type = 'reservation' AND status IN ('reserved', 'expired')) OR (type IN ('blocked', 'tolerance') AND status = 'confirmed'))");
            DB::statement("ALTER TABLE appointments ADD CONSTRAINT appointments_cancellation CHECK ((status = 'cancelled' AND cancellation_type IS NOT NULL) OR (status <> 'cancelled' AND cancellation_type IS NULL))");
            DB::statement("ALTER TABLE appointments ADD CONSTRAINT appointments_expiry CHECK ((type IN ('hold', 'reservation') AND hold_expires_at IS NOT NULL) OR (type NOT IN ('hold', 'reservation') AND hold_expires_at IS NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('appointment_events');
        Schema::dropIfExists('appointment_edit_locks');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('service_requests');
        Schema::dropIfExists('booking_groups');
        Schema::dropIfExists('service_days');
    }
};
