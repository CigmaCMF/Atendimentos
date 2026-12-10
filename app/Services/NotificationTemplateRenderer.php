<?php

namespace App\Services;

use App\Models\Appointment;
use Illuminate\Validation\ValidationException;

class NotificationTemplateRenderer
{
    public const MARKERS = ['nome', 'codigo', 'codigo_fa', 'nif', 'data', 'hora_inicio', 'hora_fim', 'morada', 'freguesia'];

    public function values(Appointment $appointment): array
    {
        $request = $appointment->serviceRequest;
        $slots = $request->appointments()->whereDate('service_date', $appointment->service_date)->where('status', $appointment->status)->get();

        return ['nome' => $request->applicant_name, 'codigo' => $request->request_number, 'codigo_fa' => $request->request_code ?? '', 'nif' => $request->nif,
            'data' => $appointment->service_date->format('d/m/Y'), 'hora_inicio' => substr((string) $slots->min('starts_at'), 0, 5),
            'hora_fim' => substr((string) $slots->max('ends_at'), 0, 5), 'morada' => $request->address, 'freguesia' => $request->parish,
            /* as observações dos pedidos importados do Access contam como «Outros detalhes» dos objetos */
            'objetos' => implode(', ', array_filter([trim((string) $request->requested_items), trim((string) preg_replace('/\s*\R+\s*/u', ', ', (string) $request->notes))]))];
    }

    public function validateMarkers(string $text, array $markers = self::MARKERS): void
    {
        $unknown = preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn (array $m): string => in_array($m[1], $markers, true) ? '' : $m[0], $text);
        if (str_contains($unknown, '{{') || str_contains($unknown, '}}')) {
            throw ValidationException::withMessages(['body' => 'Utilize apenas os marcadores apresentados.']);
        }
    }

    public function render(Appointment $appointment, string $body): string
    {
        $this->validateMarkers($body);
        $values = $this->values($appointment);

        return preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn (array $m): string => (string) $values[$m[1]], $body);
    }
}
