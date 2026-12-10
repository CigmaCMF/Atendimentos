<?php

namespace App\Http\Controllers;

use App\Services\AgendaService;
use App\Services\ApplicationDataService;
use App\Services\DataImportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    public function __construct(private AgendaService $agenda, private ApplicationDataService $data) {}

    public function bootstrap(): JsonResponse
    {
        $pending = $this->agenda->query()->where('a.type', 'collection')->where('a.status', 'confirmed')
            ->whereBetween('a.service_date', [now()->subDays(120)->toDateString(), now()->subDay()->toDateString()])
            ->selectRaw('a.service_date as data, COUNT(*) as count')->groupBy('a.service_date')->orderBy('a.service_date')->get();
        $tables = [];
        foreach (array_keys(ApplicationDataService::RESOURCES) as $name) {
            $tables[$name] = $this->data->resource($name, null, $name === 'impressoes' ? 100 : null);
        }
        $years = $this->agenda->query()->select('a.service_date')->distinct()->pluck('a.service_date')->map(fn (string $date): string => substr($date, 0, 4))->unique()->sortDesc()->values();
        $closedDays = $this->agenda->query()->where('a.type', 'tolerance')->where('a.service_date', '>', now()->toDateString())->pluck('a.service_date')->merge(DB::table('holidays')->pluck('holiday_date'))->flip();
        $nextWorkDay = CarbonImmutable::tomorrow();
        for ($i = 0; $i < 365 && ($nextWorkDay->isWeekend() || $closedDays->has($nextWorkDay->toDateString())); $i++) {
            $nextWorkDay = $nextWorkDay->addDay();
        }

        return response()->json([
            ...$tables, 'today' => now()->toDateString(), 'next_work_day' => $nextWorkDay->toDateString(),
            'config' => array_intersect_key($this->agenda->settings(), array_flip(ApplicationDataService::CONFIG_KEYS)),
            'versions' => $this->data->settingVersions(), 'pending' => $pending, 'pending_count' => $pending->sum('count'), 'years' => $years,
            'reservations' => $this->agenda->rows($this->agenda->query()->whereIn('a.type', ['reservation', 'hold']), false),
            'total' => $this->agenda->query()->count('a.id'),
            'created_here_count' => $this->agenda->query()->where('a.imported_from_access', false)->whereNotIn('a.type', ['hold', 'reservation'])->count('a.id'),
            'table_counts' => ['agend' => $this->agenda->query()->count('a.id')] + collect(ApplicationDataService::RESOURCES)->mapWithKeys(fn (array $definition, string $name): array => [$name => DB::table($definition['table'])->when($name === 'utilizadores', fn ($q) => $q->where('is_operator', true))->count()])->all(),
            'campanhas' => CampaignController::list(),
            'revision' => $this->agenda->revision(),
        ]);
    }

    public function revision(): JsonResponse
    {
        return response()->json(['revision' => $this->agenda->revision()]);
    }

    public function configure(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'changes' => ['required', 'array:'.implode(',', ApplicationDataService::CONFIG_KEYS)], 'versions' => ['present', 'array'],
            ...collect(ApplicationDataService::CONFIG_RULES)->mapWithKeys(fn (array $rules, string $key): array => ['changes.'.$key => $rules])->all(),
        ]);

        return response()->json($this->data->configure($validated['changes'], $validated['versions'], $request->user()));
    }

    public function wasteType(Request $request): JsonResponse
    {
        $data = $request->validate(['nome' => ['required', 'string', 'max:120']]);
        abort_if(trim($data['nome']) === '', 422, 'Indique o nome do resíduo.');

        return response()->json($this->data->addWasteType($data['nome'], $request->user()));
    }

    public function resource(Request $request, string $resource): JsonResponse
    {
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        return response()->json(['data' => $this->data->resource($resource, $data['date'] ?? null, $resource === 'impressoes' ? 100 : null)]);
    }

    public function mutate(Request $request, string $resource): JsonResponse
    {
        $validated = $request->validate([
            'operations' => ['required', 'array', 'min:1', 'max:200'],
            'operations.*.id' => ['required', 'string', 'max:80', 'distinct'],
            'operations.*.type' => ['required', Rule::in(['create', 'update', 'delete'])],
            'operations.*.version' => ['nullable', 'integer', 'min:1'],
            'operations.*.data' => ['sometimes', 'array'],
            'operations.*.data.data' => ['sometimes', 'date_format:Y-m-d'],
            'operations.*.data.desc' => ['sometimes', 'string', 'max:255'],
            'operations.*.data.utilizador' => ['sometimes', 'string', 'max:100'],
            'operations.*.data.nome' => ['sometimes', 'nullable', 'string', 'max:255'],
            'operations.*.data.email' => ['sometimes', 'nullable', 'string', 'max:255'],
            'operations.*.data.texto' => ['sometimes', 'string', 'max:10000'],
            'operations.*.data.inicio' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'operations.*.data.fim' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'operations.*.data.importante' => ['sometimes', 'boolean'],
            'operations.*.data.ficheiro' => ['sometimes', 'nullable', 'string', 'max:255'],
            'operations.*.data.documento' => ['sometimes', 'nullable', 'uuid'],
            'operations.*.data.onde' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        return response()->json($this->data->mutate($resource, $validated['operations'], $request->user()));
    }

    public function export(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);
        $document = $this->bootstrap()->getData(true);
        $document['impressoes'] = $this->data->resource('impressoes');
        $document['agend'] = $this->agenda->rows($this->agenda->query()->orderBy('a.id'));
        unset($document['reservations'], $document['pending'], $document['years']);

        return response()->json(['app' => 'CIGMA Remoções a Pedido', 'formato' => 2, 'exportado' => now()->toIso8601String(), 'dados' => $document]);
    }

    public function import(Request $request, DataImportService $importer): JsonResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);
        $validated = $request->validate(['dados' => ['required', 'array'], 'mode' => ['required', 'in:replace,upsert'], 'resource' => ['nullable', 'prohibits:resources', Rule::in(['agend', 'feriados', 'utilizadores', 'impressoes', 'alertas'])], 'resources' => ['sometimes', 'array', 'min:1', 'max:5'], 'resources.*' => ['required', 'distinct', Rule::in(['agend', 'feriados', 'utilizadores', 'impressoes', 'alertas'])]]);
        $data = $validated['dados'];
        $resource = $validated['resource'] ?? null;
        $resources = $validated['resources'] ?? ($resource !== null ? [$resource] : null);
        if ($resources !== null) {
            $data = array_intersect_key($data, array_flip([...$resources, ...($resource === null ? ['config'] : [])]));
        }
        $result = DB::transaction(function () use ($validated, $data, $resources, $importer, $request): array {
            DB::table('application_locks')->where('name', 'data')->lockForUpdate()->first();
            if ($validated['mode'] === 'replace') {
                if ($resources === null || in_array('agend', $resources, true)) {
                    DB::table('appointments')->whereNotNull('public_id')->update(['deleted_at' => now()]);
                }
                foreach (ApplicationDataService::RESOURCES as $name => $definition) {
                    if ($resources === null || in_array($name, $resources, true)) {
                        if ($name === 'utilizadores') {
                            DB::table('users')->where('is_operator', true)->update(['is_operator' => false]);
                        } else {
                            DB::table($definition['table'])->delete();
                        }
                    }
                }
            }
            $result = $importer->import(['dados' => $data], $validated['mode'] === 'upsert');
            $this->data->audit($request->user(), 'data.imported', ['mode' => $validated['mode'], 'resources' => $resources]);

            return $result;
        });

        return response()->json(['result' => $result, 'revision' => $this->agenda->revision()]);
    }

    public function statistics(Request $request): JsonResponse
    {
        $v = $request->validate(['year' => ['nullable', 'regex:/^(all|\d{4})$/'], 'month' => ['nullable', 'regex:/^(0[1-9]|1[0-2])$/'], 'base' => ['nullable', Rule::in(['servico', 'registo'])]]);
        $year = $v['year'] ?? now()->format('Y');
        $month = $v['month'] ?? '';
        $base = $v['base'] ?? 'servico';
        $query = $this->agenda->query()->where('a.type', 'collection');
        $all = (clone $query)->get(['a.service_date', 'a.starts_at', 'a.ends_at', 'a.status', 'a.cancellation_type', DB::raw($this->agenda->outcomeSql().' as outcome'), 'creator.username as operator_login', 'r.parish', 'r.nif', 'r.applicant_name', DB::raw('COALESCE(a.registered_at, r.submitted_at, a.created_at) as registered_at')])
            ->each(function (object $r) use ($base): void {
                $r->registered_on = substr((string) $r->registered_at, 0, 10);
                /* date that places the request in a period: service date, or registration date in the «Data de registo» tab */
                $r->period_date = $base === 'registo' ? $r->registered_on : $r->service_date;
            });
        $years = $all->map(fn (object $r): string => substr($r->period_date, 0, 4))->unique()->sortDesc()->values()->all();
        if ($year !== 'all' && $years !== [] && ! in_array($year, $years, true)) {
            $year = $years[0];
            $month = '';
        }
        $period = $year === 'all' ? 'all' : $year.($month ? '-'.$month : '');
        $rows = $all->filter(fn (object $r): bool => $period === 'all' || str_starts_with($r->period_date, $period));
        $state = fn (object $r): string => $r->status === 'cancelled' ? 'Cancelado' : match ($r->outcome) {
            'Sim' => 'Realizado', 'Não' => 'Não realizado', default => 'Agendado'
        };
        $count = fn ($list, callable $key): array => $list->countBy($key)->sortDesc()->map(fn ($count, $label): array => [(string) $label, (int) $count])->values()->all();
        $n = $rows->count();
        $done = $rows->filter(fn ($r): bool => $state($r) === 'Realizado')->count();
        $failed = $rows->filter(fn ($r): bool => $state($r) === 'Não realizado')->count();
        $cancelled = $rows->filter(fn ($r): bool => $state($r) === 'Cancelado')->count();
        $scheduled = $rows->filter(fn ($r): bool => $state($r) === 'Agendado');
        $scheduledCount = $scheduled->count();
        $stateSummary = [
            'total' => $n,
            'ag' => $n - $cancelled,
            'can' => $cancelled,
            'agDet' => [['Realizados', $done], ['Não realizados', $failed], ['Por realizar / validar', $scheduledCount]],
            'canDet' => [
                ['Pelo munícipe', $rows->where('cancellation_type', 'citizen')->count()],
                ['Pelo departamento', $rows->where('cancellation_type', 'department')->count()],
                ['Outro', $rows->where('cancellation_type', 'other')->count()],
            ],
        ];
        $parishSummary = $rows->groupBy(fn ($r): string => trim((string) $r->parish) ?: '(sem freguesia)')
            ->map(fn ($parishRows, $parish): array => [
                'f' => (string) $parish,
                'ag' => $parishRows->where('status', '!=', 'cancelled')->count(),
                'can' => $parishRows->where('status', 'cancelled')->count(),
                't' => $parishRows->count(),
            ])->values()->all();
        $pending = $scheduled->filter(fn ($r): bool => $r->service_date < now()->toDateString())->count();
        $holidays = DB::table('holidays')->pluck('holiday_date')->flip();
        $tolerances = $this->agenda->query()->where('a.type', 'tolerance')->pluck('a.service_date')->flip();
        $from = $period === 'all' ? (($years ? min($years) : now()->format('Y')).'-01-01') : ($month ? $period.'-01' : $year.'-01-01');
        $end = $period === 'all' ? now()->toDateString() : ($month ? CarbonImmutable::parse($from)->endOfMonth()->toDateString() : $year.'-12-31');
        $capacity = 0;
        for ($d = CarbonImmutable::parse($from); $d->toDateString() <= $end && $d->isBefore(CarbonImmutable::today()); $d = $d->addDay()) {
            if (! $d->isWeekend() && ! $holidays->has($d->toDateString()) && ! $tolerances->has($d->toDateString())) {
                $capacity += 6;
            }
        }
        $occupied = [];
        /* occupancy always follows the service date, also in the registration tab (CSV) */
        $serviceRows = $base === 'registo' ? $all->filter(fn (object $r): bool => $period === 'all' || str_starts_with($r->service_date, $period)) : $rows;
        foreach ($serviceRows as $row) {
            if ($row->service_date >= now()->toDateString() || $row->status === 'cancelled' || $holidays->has($row->service_date) || $tolerances->has($row->service_date) || CarbonImmutable::parse($row->service_date)->isWeekend()) {
                continue;
            }
            for ($h = (int) substr($row->starts_at, 0, 2); $h < (int) substr($row->ends_at, 0, 2); $h++) {
                $occupied[$row->service_date.'|'.$h] = true;
            }
        }
        $evol = [];
        $short = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        for ($i = 0; $i < 12; $i++) {
            $d = $year === 'all' ? CarbonImmutable::today()->startOfMonth()->subMonths(11 - $i) : CarbonImmutable::parse($year.'-01-01')->addMonths($i);
            $prefix = $d->format('Y-m');
            $evol[] = [$short[$d->month - 1].($year === 'all' ? ' '.$d->format('y') : ''), $all->filter(fn ($r): bool => str_starts_with($r->period_date, $prefix) && $r->status !== 'cancelled')->count(), $month === $d->format('m')];
        }
        $pct = fn (int $v): int => $n ? (int) round($v / $n * 100) : 0;
        $occupancy = ['TAXA DE OCUPAÇÃO', $capacity ? round(count($occupied) / $capacity * 100).'%' : '—', count($occupied).' de '.$capacity.' horários (dias já decorridos)'];
        if ($base === 'registo') {
            /* occupancy belongs to the service date; by registration date show requests booked for another month */
            $active = $rows->where('status', '!=', 'cancelled');
            $otherMonth = $active->filter(fn ($r): bool => substr($r->registered_on, 0, 7) !== substr($r->service_date, 0, 7))->count();
            $lastKpi = ['SERVIÇO NOUTRO MÊS', $otherMonth, ($active->count() ? round($otherMonth / $active->count() * 100) : 0).'% dos agendados (serviço num mês diferente do registo)'];
        } else {
            $lastKpi = $occupancy;
        }
        $legacyDims = [
            ['Por estado', $count($rows, $state)],
            ['Por freguesia', $count($rows->where('status', '!=', 'cancelled'), fn ($r) => $r->parish ?: '(sem valor)')],
            ['Cancelamentos por tipo', $count($rows->where('status', 'cancelled'), fn ($r) => $r->outcome ?: '(sem valor)')],
            ['Por horário', $count($rows->where('status', '!=', 'cancelled'), fn ($r) => substr($r->starts_at, 0, 5).' - '.substr($r->ends_at, 0, 5))],
        ];
        $dims = [
            $legacyDims[3],
            ['Registos por utilizador', array_slice($count($rows, fn ($r) => $r->operator_login ?: '(sem valor)'), 0, 15)],
            ['Munícipes com mais pedidos', array_slice(array_values(array_filter($count($rows->where('status', '!=', 'cancelled')->filter(fn ($r) => $r->nif), fn ($r) => $r->applicant_name.' ('.$r->nif.')'), fn ($pair): bool => $pair[1] > 1)), 0, 10)],
        ];
        $csv = [
            ['Estado dos pedidos', [['Agendados', $stateSummary['ag']], ...$stateSummary['agDet'], ['Cancelados', $stateSummary['can']], ...$stateSummary['canDet']]],
            ['Pedidos por freguesia', array_map(fn (array $parish): array => [$parish['f'], $parish['t']], $parishSummary)],
            ...$legacyDims,
            ['Utilizador', $count($rows, fn ($r) => $r->operator_login ?: '(sem valor)')],
            ['Mês', $count($rows, fn ($r) => substr($r->period_date, 0, 7))],
        ];

        return response()->json(['year' => $year, 'month' => $month, 'anos' => $years, 'mesesAno' => $all->filter(fn ($r) => str_starts_with($r->period_date, $year))->map(fn ($r) => substr($r->period_date, 5, 2))->unique()->values(), 'periodo' => $period, 'lbl' => $period === 'all' ? 'Todo o período' : ($month ? $period : 'Ano '.$year), 'evol' => $evol, 'base' => $base, 'evolTit' => $base === 'registo' ? 'Pedidos por mês de registo (sem cancelados)' : 'Pedidos por mês do serviço (sem cancelados)', 'dims' => $dims, 'estado' => $stateSummary, 'freg' => $parishSummary, 'ocupacao' => $occupancy,
            'csv' => $csv,
            'kpis' => [['PEDIDOS', $n, $scheduled->count().' agendados por realizar/validar'], ['REALIZADOS', $done, $pct($done).'% dos pedidos'], ['NÃO REALIZADOS', $failed, $pending.' serviço(s) passados por validar'], ['CANCELADOS', $cancelled, $pct($cancelled).'% dos pedidos'], $lastKpi]]);
    }
}
