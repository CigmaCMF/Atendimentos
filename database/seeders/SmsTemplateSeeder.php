<?php

namespace Database\Seeders;

use App\Models\SmsTemplate;
use Illuminate\Database\Seeder;

class SmsTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['cancelled', 'Cancelamento da recolha', 'CM Funchal - Pedido {{ codigo }}. A recolha prevista para {{ data }} foi cancelada. Para esclarecimentos, contacte a Câmara Municipal do Funchal.'],
            ['rescheduled', 'Reagendamento da recolha', 'CM Funchal - Pedido {{ codigo }}. A recolha foi reagendada para {{ data }}, entre as {{ hora_inicio }} e as {{ hora_fim }}. Prepare os objetos conforme as instruções recebidas.'],
        ] as [$event, $name, $body]) {
            SmsTemplate::withTrashed()->firstOrCreate(['name' => $name, 'event_type' => $event], ['body' => $body]);
        }
    }
}
