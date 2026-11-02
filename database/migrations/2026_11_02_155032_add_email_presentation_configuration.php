<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_signatures', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->text('body');
            $table->string('image_path')->nullable();
            $table->unsignedSmallInteger('image_width')->default(480);
            $table->unsignedInteger('row_version')->default(1);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::table('email_templates', function (Blueprint $table): void {
            $table->foreignId('email_signature_id')->nullable()->constrained()->restrictOnDelete();
        });
        Schema::table('request_notifications', function (Blueprint $table): void {
            $table->json('email_signature')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('request_notifications', fn (Blueprint $table) => $table->dropColumn('email_signature'));
        Schema::table('email_templates', fn (Blueprint $table) => $table->dropConstrainedForeignId('email_signature_id'));
        Schema::dropIfExists('email_signatures');
    }
};
