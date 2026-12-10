<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use App\Models\NotificationType;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        NotificationType::withTrashed()->updateOrCreate(['code' => 'email'], ['name' => 'Email', 'deleted_at' => null]);
        $details = '<p>Lembramos que <strong>é obrigatória a presença de uma pessoa no local, no dia e à hora agendados</strong>, para efetuar o pagamento e, no caso de resíduos pesados e/ou volumosos, prestar o apoio necessário à recolha.</p>
<h3>Localização dos resíduos</h3><p>Os resíduos devem ser colocados o mais próximo possível do local onde a viatura irá parar para efetuar o carregamento.</p>
<h3>Resíduos abrangidos pelo pedido</h3><p>Apenas serão recolhidos os resíduos identificados e quantificados no pedido de agendamento. Se pretender acrescentar outros resíduos, contacte-nos com antecedência para verificarmos a possibilidade de os incluir na recolha.</p>
<h3>Pagamento</h3><p>O pagamento é efetuado por Multibanco no local, de acordo com os seguintes preços:</p>{{ precos }}';
        foreach ([
            ['confirmed', 'Confirmação', 'Confirmação de agendamento da recolha de resíduos', '<p>Exmo(a). Senhor(a) {{ nome }},</p><p>Informamos que a recolha de resíduos que solicitou está agendada para o dia <strong>{{ data }}, entre as {{ hora_inicio }}h e as {{ hora_fim }}h</strong>, devendo aguardar o mesmo durante esse intervalo.</p><p>Pedido: <strong>{{ codigo }}</strong><br>Local: {{ morada }} · {{ freguesia }}</p>'.$details],
            ['rescheduled', 'Reagendamento', 'Reagendamento da recolha de resíduos', '<p>Exmo(a). Senhor(a) {{ nome }},</p><p>A recolha de resíduos do pedido <strong>{{ codigo }}</strong> foi reagendada para o dia <strong>{{ data }}, entre as {{ hora_inicio }}h e as {{ hora_fim }}h</strong>, devendo aguardar o mesmo durante esse intervalo.</p><p>Local: {{ morada }} · {{ freguesia }}</p>'.$details],
            ['cancelled', 'Cancelamento', 'Cancelamento da recolha de resíduos', '<p>Exmo(a). Senhor(a) {{ nome }},</p><p>Informamos que a recolha de resíduos do pedido <strong>{{ codigo }}</strong>, prevista para o dia <strong>{{ data }}, entre as {{ hora_inicio }}h e as {{ hora_fim }}h</strong>, foi cancelada.</p><p>Para esclarecimentos ou para solicitar um novo agendamento, contacte a Câmara Municipal do Funchal.</p>'],
        ] as [$event, $name, $subject, $body]) {
            EmailTemplate::withTrashed()->firstOrCreate(['event_type' => $event], compact('name', 'subject', 'body'));
        }
    }
}
