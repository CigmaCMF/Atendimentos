<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('event_type', 30)->index();
            $table->string('name', 100);
            $table->text('body');
            $table->unsignedInteger('row_version')->default(1);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::table('email_templates', function (Blueprint $table): void {
            $table->dropUnique(['event_type']);
            $table->index('event_type');
            $table->softDeletes();
        });
        Schema::table('request_notifications', function (Blueprint $table): void {
            $table->foreignId('sms_template_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedInteger('sms_template_version')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('email_templates')->select('event_type')->groupBy('event_type')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Existem vários modelos para o mesmo evento. Exporte e resolva os duplicados antes de reverter esta migração.');
        }
        Schema::table('request_notifications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('sms_template_id');
            $table->dropColumn('sms_template_version');
        });
        Schema::table('email_templates', function (Blueprint $table): void {
            $table->dropIndex(['event_type']);
            $table->dropSoftDeletes();
            $table->unique('event_type');
        });
        Schema::dropIfExists('sms_templates');
    }
};
