<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('event_type', 30)->unique();
            $table->string('name', 100);
            $table->string('subject', 200);
            $table->mediumText('body');
            $table->unsignedInteger('row_version')->default(1);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::table('request_notifications', function (Blueprint $table): void {
            $table->mediumText('body')->change();
            $table->string('subject', 200)->nullable();
            $table->foreignId('email_template_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedInteger('email_template_version')->nullable();
            $table->string('mail_message_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('request_notifications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('email_template_id');
            $table->dropColumn(['subject', 'email_template_version', 'mail_message_id']);
        });
        Schema::dropIfExists('email_templates');
    }
};
