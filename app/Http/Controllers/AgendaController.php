<?php

namespace App\Http\Controllers;

use App\Http\Requests\AgendaTransactionRequest;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgendaController extends Controller
{
    public function __construct(private AgendaService $agenda) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:200'], 'nif' => ['nullable', 'string', 'max:32'], 'code' => ['nullable', 'string', 'max:80'],
            'estado' => ['nullable', 'string', 'max:40'], 'periodo' => ['nullable', 'in:todos,futuros,passados'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'], 'page' => ['nullable', 'integer', 'min:1'], 'calendar' => ['nullable', 'boolean'], 'list' => ['nullable', 'boolean'],
        ]);
        $query = $this->agenda->filter($this->agenda->query(), array_diff_key($filters, ['estado' => true]));
        /* Lista da Agenda: sem horários em agendamento nem tolerâncias de ponto (não são pedidos) */
        $list = $request->boolean('list');
        $facets = (clone $query)->where('a.type', '!=', 'hold')->when($list, fn ($q) => $q->whereNotIn('a.type', ['tolerance', 'blocked']))->selectRaw($this->agenda->stateSql().' as state, COUNT(*) as count')->groupByRaw($this->agenda->stateSql())->pluck('count', 'state')->all();
        $query = $this->agenda->filter($this->agenda->query(), $filters);
        if ($list) {
            $query->where('a.type', '!=', 'hold')->whereNotIn('a.type', ['tolerance', 'blocked']);
        }
        $total = (clone $query)->count('a.id');
        $size = (int) ($filters['per_page'] ?? 25);
        $page = (int) ($filters['page'] ?? 1);
        $rows = $this->agenda->rows($query->orderByDesc('a.service_date')->orderBy('a.starts_at')->orderBy('a.id')->offset(($page - 1) * $size)->limit($size), ! ($filters['calendar'] ?? false));

        return response()->json(['data' => $rows, 'meta' => ['total' => $total, 'page' => $page, 'per_page' => $size, 'last_page' => max(1, (int) ceil($total / $size)), 'states' => $facets], 'revision' => $this->agenda->revision()]);
    }

    public function show(string $key): JsonResponse
    {
        $row = $this->agenda->find($key);
        $group = $row['grupo'] ? $this->agenda->rows($this->agenda->query()->where('a.booking_group_id', $row['grupo'])) : [$row];

        return response()->json(['data' => $row, 'group' => $group]);
    }

    public function transaction(AgendaTransactionRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request): JsonResponse {
            $id = $request->validated('request_id');
            $hash = hash('sha256', json_encode($request->validated(), JSON_THROW_ON_ERROR));
            DB::table('agenda_transactions')->insertOrIgnore(['id' => $id, 'user_id' => $request->user()->id, 'request_hash' => $hash, 'created_at' => now()]);
            $transaction = DB::table('agenda_transactions')->where('id', $id)->lockForUpdate()->first();
            abort_if((int) $transaction->user_id !== (int) $request->user()->id || ! hash_equals($transaction->request_hash, $hash), 409, 'O identificador deste pedido já foi utilizado.');
            if ($transaction->response !== null) {
                return response()->json(json_decode($transaction->response, true, flags: JSON_THROW_ON_ERROR));
            }
            $result = $this->agenda->transaction($request->validated('operations'), $request->user(), $request->validated('session'));
            DB::table('agenda_transactions')->where('id', $id)->update(['response' => json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);

            return response()->json($result);
        }, attempts: 3);
    }

    public function lock(Request $request, string $key): JsonResponse
    {
        $data = $request->validate(['session' => ['required', 'string', 'max:80'], 'release' => ['sometimes', 'boolean']]);

        return DB::transaction(function () use ($data, $request, $key): JsonResponse {
            $row = DB::table('appointments')->where('public_id', $key)->whereNull('deleted_at')->lockForUpdate()->first();
            abort_unless($row, 404);
            $lease = DB::table('appointment_edit_locks')->where('appointment_id', $row->id)->first();
            $own = $lease && $lease->session_key === $data['session'] && (int) $lease->user_id === (int) $request->user()->id;
            abort_if(! $own && $lease && CarbonImmutable::parse($lease->expires_at)->isFuture(), 409, 'Este registo está a ser editado noutro posto.');
            if (! empty($data['release'])) {
                DB::table('appointment_edit_locks')->where('appointment_id', $row->id)->delete();
            } else {
                DB::table('appointment_edit_locks')->updateOrInsert(['appointment_id' => $row->id], ['user_id' => $request->user()->id, 'session_key' => $data['session'], 'expires_at' => now()->addHours(2)]);
            }
            $this->agenda->changed();

            return response()->json(['data' => $this->agenda->find($key)]);
        });
    }
}
