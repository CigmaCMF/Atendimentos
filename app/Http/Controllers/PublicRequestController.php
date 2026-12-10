<?php

namespace App\Http\Controllers;

use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicRequestController extends Controller
{
    public function __construct(private AgendaService $agenda) {}

    public function availability(Request $request): JsonResponse
    {
        $v = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        $month = CarbonImmutable::createFromFormat('!Y-m', $v['month']);
        $config = $this->agenda->settings();
        $from = $month->startOfMonth()->max(CarbonImmutable::tomorrow())->max(CarbonImmutable::parse($config['agendaDesde'] ?? '2000-01-01'));
        $to = $month->endOfMonth()->min(CarbonImmutable::today()->addYear())->min(CarbonImmutable::parse($config['agendaAte'] ?? CarbonImmutable::today()->addYear()->toDateString()));
        $holidays = DB::table('holidays')->whereBetween('holiday_date', [$from->toDateString(), $to->toDateString()])->pluck('holiday_date')->flip();
        $bookings = $this->agenda->query()->whereBetween('a.service_date', [$from->toDateString(), $to->toDateString()])->where('a.status', '!=', 'cancelled')->get(['a.service_date', 'a.starts_at', 'a.ends_at'])->groupBy('service_date');
        $days = [];
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $date = $day->toDateString();
            if ($day->isWeekend() || $holidays->has($date)) {
                continue;
            }
            $occupied = [];
            foreach ($bookings->get($date, collect()) as $row) {
                for ($hour = (int) substr($row->starts_at, 0, 2); $hour < (int) substr($row->ends_at, 0, 2); $hour++) {
                    $occupied[$hour] = true;
                }
            }
            if (count($occupied) >= (int) ($config['limiteDia'] ?? 5)) {
                continue;
            }
            $slots = [];
            for ($hour = 8; $hour < 14; $hour++) {
                if (! isset($occupied[$hour])) {
                    $slots[] = ['start' => sprintf('%02d:00', $hour), 'end' => sprintf('%02d:00', $hour + 1)];
                }
            }
            if ($slots) {
                $days[] = ['date' => $date, 'slots' => $slots];
            }
        }

        return response()->json(['month' => $v['month'], 'days' => $days]);
    }

    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'applicant_name' => ['required', 'string', 'max:255'], 'nif' => ['required', 'string', 'max:32'], 'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'], 'address' => ['required', 'string', 'max:2000'], 'parish' => ['required', 'string', 'max:120'],
            'requested_items' => ['required', 'string', 'max:5000'], 'request_code' => ['nullable', 'string', 'max:80'], 'notes' => ['nullable', 'string', 'max:5000'],
            'service_date' => ['required', 'date_format:Y-m-d', 'after:today', 'before_or_equal:'.now()->addYear()->toDateString()], 'starts_at' => ['required', 'regex:/^(0[89]|1[0-3]):00$/'],
        ]);
        $key = (string) Str::uuid();
        $data = ['data' => $v['service_date'], 'horario' => $v['starts_at'].' - '.sprintf('%02d:00', ((int) substr($v['starts_at'], 0, 2)) + 1),
            'codigo' => trim((string) ($v['request_code'] ?? '')) ?: 'Pedido', 'codigoFA' => $v['request_code'] ?? '', 'nome' => $v['applicant_name'], 'nif' => $v['nif'], 'telefone' => $v['phone'], 'email' => $v['email'] ?? '',
            'morada' => $v['address'], 'freguesia' => $v['parish'], 'objetos' => $v['requested_items'], 'obs' => $v['notes'] ?? ''];
        if (in_array($data['codigo'], ['A agendar', 'Reserva', 'TOLERÂNCIA'], true)) {
            throw ValidationException::withMessages(['request_code' => 'Indique um código de pedido válido.']);
        }
        $this->agenda->transaction([['type' => 'create', 'id' => $key, 'data' => $data]], null, 'public');
        $number = DB::table('appointments')->join('service_requests', 'service_requests.id', '=', 'appointments.service_request_id')->where('appointments.public_id', $key)->value('service_requests.request_number');

        return response()->json(['message' => 'Pedido registado com sucesso.', 'request_id' => $key, 'request_number' => $number, 'service_date' => $v['service_date'], 'starts_at' => $v['starts_at']], 201);
    }
}
