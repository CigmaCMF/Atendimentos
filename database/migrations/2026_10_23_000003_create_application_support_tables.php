<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 80)->unique();
            $table->text('message');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('important')->default(false);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('row_version')->default(1);
            $table->unsignedInteger('imported_version')->nullable();
            $table->timestamps();
        });
        Schema::create('documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('kind', ['service_sheet', 'attachment', 'map']);
            $table->date('service_date')->nullable();
            $table->foreign('service_date')->references('date')->on('service_days')->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->string('path')->unique();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['kind', 'service_date']);
        });
        Schema::create('print_logs', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 80)->unique();
            $table->date('printed_date')->nullable();
            $table->foreign('printed_date')->references('date')->on('service_days')->restrictOnDelete();
            $table->dateTime('printed_at')->nullable()->index();
            $table->string('file_name')->nullable();
            $table->string('location')->nullable();
            $table->uuid('document_id')->nullable();
            $table->foreign('document_id')->references('id')->on('documents')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedInteger('row_version')->default(1);
            $table->unsignedInteger('imported_version')->nullable();
            $table->timestamps();
        });
        Schema::create('application_settings', function (Blueprint $table) {
            $table->string('key', 80)->primary();
            $table->json('value');
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('row_version')->default(1);
            $table->unsignedInteger('imported_version')->nullable();
            $table->timestamps();
        });
        Schema::create('application_locks', function (Blueprint $table) {
            $table->string('name', 50)->primary();
        });
        Schema::create('application_revisions', function (Blueprint $table) {
            $table->string('name', 50)->primary();
            $table->unsignedBigInteger('version')->default(0);
        });
        Schema::create('agenda_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('request_hash', 64);
            $table->json('response')->nullable();
            $table->timestamp('created_at')->index();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('action', 100);
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->index();
        });
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE documents ADD CONSTRAINT documents_ownership CHECK ((kind = 'service_sheet' AND service_date IS NOT NULL AND appointment_id IS NULL) OR (kind IN ('attachment', 'map') AND service_date IS NULL AND appointment_id IS NOT NULL))");
            DB::statement('ALTER TABLE announcements ADD CONSTRAINT announcements_date_range CHECK (starts_on IS NULL OR ends_on IS NULL OR starts_on <= ends_on)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('agenda_transactions');
        Schema::dropIfExists('application_revisions');
        Schema::dropIfExists('application_locks');
        Schema::dropIfExists('application_settings');
        Schema::dropIfExists('print_logs');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('announcements');
    }
};
