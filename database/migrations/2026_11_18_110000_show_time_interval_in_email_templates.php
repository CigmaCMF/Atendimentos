<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CHANGES = [
        'confirmed' => [
            'está agendada para o dia <strong>{{ data }}, às {{ hora_inicio }}h</strong>.',
            'está agendada para o dia <strong>{{ data }}, entre as {{ hora_inicio }}h e as {{ hora_fim }}h</strong>, devendo aguardar o mesmo durante esse intervalo.',
        ],
        'rescheduled' => [
            'foi reagendada para o dia <strong>{{ data }}, às {{ hora_inicio }}h</strong>.',
            'foi reagendada para o dia <strong>{{ data }}, entre as {{ hora_inicio }}h e as {{ hora_fim }}h</strong>, devendo aguardar o mesmo durante esse intervalo.',
        ],
        'cancelled' => [
            'prevista para o dia <strong>{{ data }}, às {{ hora_inicio }}h</strong>, foi cancelada',
            'prevista para o dia <strong>{{ data }}, entre as {{ hora_inicio }}h e as {{ hora_fim }}h</strong>, foi cancelada',
        ],
    ];

    public function up(): void
    {
        $this->swap(false);
    }

    public function down(): void
    {
        $this->swap(true);
    }

    private function swap(bool $reverse): void
    {
        foreach (self::CHANGES as $event => [$old, $new]) {
            [$from, $to] = $reverse ? [$new, $old] : [$old, $new];
            $template = DB::table('email_templates')->where('event_type', $event)->first();
            if (! $template || ! str_contains((string) $template->body, $from)) {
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
