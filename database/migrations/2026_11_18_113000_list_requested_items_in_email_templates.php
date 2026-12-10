<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD = '<h3>Resíduos abrangidos pelo pedido</h3><p>Apenas serão recolhidos';

    private const NEW = '<h3>Resíduos abrangidos pelo pedido</h3><p><strong>{{ objetos }}</strong></p><p>Apenas serão recolhidos';

    public function up(): void
    {
        $this->swap(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->swap(self::NEW, self::OLD);
    }

    private function swap(string $from, string $to): void
    {
        foreach (DB::table('email_templates')->whereIn('event_type', ['confirmed', 'rescheduled'])->get() as $template) {
            if (! str_contains((string) $template->body, $from)) {
                continue;
            }
            DB::table('email_templates')->where('id', $template->id)->update([
                'body' => str_replace($from, $to, (string) $template->body),
                'row_version' => $template->row_version + 1,
                'updated_at' => now(),
            ]);
        }
    }
};
