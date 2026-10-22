<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('record_key', 80)->nullable()->unique();
            $table->date('service_date')->nullable();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->index(['service_date', 'starts_at']);
            $table->string('reference_code', 80)->default('');
            $table->string('outcome', 100)->default('');
            $table->text('outcome_reason')->nullable();
            $table->string('operator_login')->nullable();
            $table->timestamp('registered_at')->nullable();
            $table->longText('history_text')->nullable();
            $table->string('session_key', 80)->nullable();
            $table->string('group_key', 80)->nullable()->index();
            $table->string('exception_reason', 1000)->nullable();
            $table->boolean('is_bank')->default(false);
            $table->unsignedInteger('row_version')->default(1);
            $table->unsignedInteger('import_version')->nullable();
            $table->string('source_reference', 80)->nullable();
            $table->timestamp('source_imported_at')->nullable();
            $table->timestamp('deleted_at')->nullable()->index();
            $table->foreignId('edit_owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('edit_session_key', 80)->nullable();
            $table->timestamp('edit_expires_at')->nullable();
        });
        foreach (['holidays', 'operators', 'print_logs', 'announcements'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('record_key', 80)->nullable()->unique();
                $table->unsignedInteger('row_version')->default(1);
                $table->unsignedInteger('import_version')->nullable();
            });
        }
        Schema::table('announcements', function (Blueprint $table) {
            $table->text('message')->change();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('important')->default(false);
            $table->string('author_login')->nullable();
            $table->string('author_name')->nullable();
        });
        Schema::table('application_settings', function (Blueprint $table) {
            $table->unsignedInteger('row_version')->default(1);
            $table->unsignedInteger('import_version')->nullable();
        });
        Schema::create('application_changes', function (Blueprint $table) {
            $table->id();
            $table->string('resource', 40);
            $table->string('record_key', 80)->nullable();
            $table->timestamp('created_at');
        });
        DB::table('application_settings')->insert(['key' => 'system.data_lock', 'value' => 'null', 'created_at' => now(), 'updated_at' => now()]);
        Schema::create('agenda_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('request_hash', 64);
            $table->longText('response')->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('owner', 120)->index();
            $table->string('name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->string('path');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
        Schema::dropIfExists('agenda_transactions');
        DB::table('application_settings')->where('key', 'system.data_lock')->delete();
        Schema::dropIfExists('application_changes');
        Schema::table('application_settings', fn (Blueprint $table) => $table->dropColumn(['row_version', 'import_version']));
        Schema::table('announcements', fn (Blueprint $table) => $table->dropColumn(['starts_on', 'ends_on', 'important', 'author_login', 'author_name']));
        foreach (['holidays', 'operators', 'print_logs', 'announcements'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropUnique(['record_key']);
                $table->dropColumn(['record_key', 'row_version', 'import_version']);
            });
        }
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['edit_owner_user_id']);
            $table->dropUnique(['record_key']);
            $table->dropIndex(['service_date', 'starts_at']);
            $table->dropIndex(['group_key']);
            $table->dropIndex(['deleted_at']);
            $table->dropColumn(['record_key', 'service_date', 'starts_at', 'ends_at', 'reference_code', 'outcome', 'outcome_reason', 'operator_login', 'registered_at', 'history_text', 'session_key', 'group_key', 'exception_reason', 'is_bank', 'row_version', 'import_version', 'source_reference', 'source_imported_at', 'deleted_at', 'edit_owner_user_id', 'edit_session_key', 'edit_expires_at']);
        });
    }
};
