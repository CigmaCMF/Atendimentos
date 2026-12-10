<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentEvent;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AgendaService
{
    /** a reserva de um horário mantém-se até esta hora do dia em que é feita */
    public const RESERVATION_UNTIL = '22:00';

    public const REQUEST_FIELDS = ['codigoFA' => 'request_code', 'nome' => 'applicant_name', 'nif' => 'nif', 'telefone' => 'phone', 'email' => 'email', 'morada' => 'address', 'freguesia' => 'parish', 'objetos' => 'requested_items', 'obs' => 'notes'];

    /** o canal de receção só é usado quando a migração que cria a coluna já foi executada */
    private static ?bool $hasChannel = null;

    private static ?bool $hasWorkOrder = null;

    /** N.º da Ordem de Trabalho (coluna criada pela migração de 2026-12-09) */
    public static function hasWorkOrder(): bool
    {
        return self::$hasWorkOrder ??= Schema::hasColumn('appointments', 'work_order_number');
    }

    public static function hasChannel(): bool
    {
        return self::$hasChannel ??= Schema::hasColumn('service_requests', 'reception_channel');
    }

    public function query(): Builder
    {
        return $this->activeAppointments()
            ->leftJoin('service_requests as r', 'r.id', '=', 'a.service_request_id')
            ->leftJoin('users as creator', 'creator.id', '=', 'a.created_by_user_id')
            ->leftJoin('appointment_edit_locks as lease', 'lease.appointment_id', '=', 'a.id')
            ->leftJoin('users as editor', 'editor.id', '=', 'lease.user_id');
    }

    private function activeAppointments(): Builder
    {
        return DB::table('appointments as a')->whereNull('a.deleted_at')
            ->where(function (Builder $query) {
                $query->whereNull('a.hold_expires_at')->orWhere('a.hold_expires_at', '>', now());
            });
    }

    public function rows(Builder $query, bool $detail = true): array
    {
        $columns = $detail ? ['a.*'] : array_map(fn (string $column): string => 'a.'.$column, ['id', 'public_id', 'service_date', 'starts_at', 'ends_at', 'hold_expires_at', 'session_key', 'booking_group_id', 'is_bank', 'exception_reason', 'type', 'resolution_reason', 'updated_at', 'created_at', 'row_version', 'imported_from_access', 'registered_at']);
        array_push($columns, 'r.request_number', 'r.request_code as funchal_alert_code', 'r.applicant_name as display_name', 'r.row_version as request_version', 'editor.name as editor_name',
            DB::raw("COALESCE(creator.username, CASE WHEN r.submission_channel = 'public' THEN 'pedido_publico' ELSE '' END) as operator_login"), 'lease.expires_at as edit_expires_at', 'lease.session_key as edit_session_key', 'lease.user_id as edit_owner_user_id',
            DB::raw($this->referenceSql().' as reference_code'), DB::raw($this->outcomeSql().' as outcome'));
        if ($detail) {
            foreach (self::REQUEST_FIELDS as $column) {
                $columns[] = 'r.'.$column;
            }
        }
        if (self::hasChannel()) {
            $columns[] = 'r.reception_channel';
        }
        if (! $detail && self::hasWorkOrder()) {
            $columns[] = 'a.work_order_number';
        }
        $rows = $query->select($columns)->get();
        $histories = $detail ? AppointmentEvent::query()->whereIn('appointment_id', $rows->pluck('id'))
            ->orderBy('id')->get(['appointment_id', 'message'])->groupBy('appointment_id')
            ->map(fn ($events): string => $events->pluck('message')->filter()->implode("\n\n")) : collect();

        return $rows->map(function (object $row) use ($detail, $histories): array {
            $row->history = $histories->get($row->id, '');

            return $this->serialize($row, $detail);
        })->all();
    }

    public function serialize(object $row, bool $detail = true): array
    {
        $result = [
            'id' => $row->public_id,
            'data' => $row->service_date,
            'horario' => substr((string) $row->starts_at, 0, 5).' - '.substr((string) $row->ends_at, 0, 5),
            'codigo' => $row->reference_code,
            'numero' => (string) ($row->request_number ?? ''),
            'codigoFA' => (string) ($row->funchal_alert_code ?? ''),
            'canal' => (string) ($row->reception_channel ?? ''),
            'ordemTrabalho' => (string) ($row->work_order_number ?? ''),
            'servico' => $row->outcome,
            'utilizador' => $row->operator_login ?? '',
            'dataRegisto' => $row->registered_at ?? '',
            'ate' => $row->hold_expires_at ? CarbonImmutable::parse($row->hold_expires_at)->getTimestampMs() : null,
            'sid' => $row->session_key,
            'grupo' => $row->booking_group_id,
            'bdp' => (bool) $row->is_bank,
            'excecao' => $row->exception_reason ?? '',
            '_c' => $row->public_id,
            '_m' => CarbonImmutable::parse($row->updated_at)->getTimestampMs(),
            '_t0' => CarbonImmutable::parse($row->created_at)->getTimestampMs(),
            '_version' => (int) $row->row_version,
            '_request_id' => $detail ? ($row->service_request_id ?? null) : null,
            '_request_version' => (int) ($row->request_version ?? 0),
            '_acc' => (bool) $row->imported_from_access,
            '_lock' => $row->edit_expires_at && CarbonImmutable::parse($row->edit_expires_at)->isFuture() ? [
                'sid' => $row->edit_session_key, 'por' => $row->edit_owner_user_id,
                'nome' => $row->editor_name ?? '',
            ] : null,
        ];
        if (! $detail && isset($row->display_name)) {
            $result['nome'] = $row->display_name;
        }
        /* reservas: nome e contacto da pessoa ficam guardados no campo de texto livre da marcação */
        if (($row->type ?? null) === 'reservation') {
            $contact = json_decode((string) ($row->resolution_reason ?? ''), true);
            $result['reservaNome'] = (string) ($contact['nome'] ?? '');
            $result['reservaContacto'] = (string) ($contact['contacto'] ?? '');
        }
        if ($detail) {
            foreach (self::REQUEST_FIELDS as $field => $column) {
                $result[$field] = (string) ($row->$column ?? '');
            }
            $result['codigo'] = $row->reference_code;
            $result['motivo'] = ($row->type ?? null) === 'reservation' ? '' : ($row->resolution_reason ?? '');
            $result['historico'] = $row->history ?? '';
            $result['_detail'] = true;
        }

        return $result;
    }

    public function find(string $key): array
    {
        $row = $this->rows($this->query()->where('a.public_id', $key));
        abort_if($row === [], 404, 'Registo não encontrado.');

        return $row[0];
    }

    public function settings(): array
    {
        return DB::table('application_settings')
            ->get()->mapWithKeys(fn (object $row): array => [$row->key => json_decode($row->value, true)])->all();
    }

    public function revision(): int
    {
        return (int) DB::table('application_revisions')->where('name', 'data')->value('version');
    }

    public function changed(): void
    {
        DB::table('application_revisions')->where('name', 'data')->increment('version');
    }

    public function filter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['from'])) {
            $query->where('a.service_date', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->where('a.service_date', '<=', $filters['to']);
        }
        if (! empty($filters['nif'])) {
            $query->where('r.nif', $filters['nif']);
        }
        if (! empty($filters['code'])) {
            if (in_array($filters['code'], ['A agendar', 'Reserva', 'TOLERÂNCIA'], true)) {
                $query->whereRaw($this->referenceSql().' = ?', [$filters['code']]);
            } else {
                $query->where(fn (Builder $q) => $q->where('r.request_number', $filters['code'])->orWhere('r.request_code', $filters['code'])->orWhere('a.closure_code', $filters['code']));
            }
        }
        if (($filters['periodo'] ?? '') === 'futuros') {
            $query->where('a.service_date', '>=', now()->toDateString());
        } elseif (($filters['periodo'] ?? '') === 'passados') {
            $query->where('a.service_date', '<', now()->toDateString());
        }
        $text = trim((string) ($filters['q'] ?? ''));
        if ($text !== '') {
            $digits = preg_replace('/\s/u', '', $text);
            if (preg_match('/^\d{9}$/', $digits)) {
                $query->where('r.nif', $digits);
            } elseif (preg_match('/^\d{4}\/\d{1,6}$/', $text)) {
                $query->where('r.request_number', sprintf('%s/%04d', substr($text, 0, 4), (int) substr($text, 5)));
            } elseif (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $text)) {
                try {
                    $query->where('a.service_date', CarbonImmutable::createFromFormat('!d/m/Y', $text)->toDateString());
                } catch (\Throwable) {
                    $query->whereRaw('1 = 0');
                }
            } else {
                $query->where(function (Builder $sub) use ($text) {
                    foreach (['r.request_number', 'r.request_code', 'creator.username', 'r.applicant_name', 'r.address', 'r.parish', 'r.requested_items', 'r.notes', 'r.phone', 'r.email'] as $column) {
                        $sub->orWhere($column, 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $text).'%');
                    }
                });
            }
        }
        if (! empty($filters['estado'])) {
            $query->whereRaw($this->stateSql().' = ?', [$filters['estado']]);
        }

        return $query;
    }

    public function stateSql(): string
    {
        return "CASE WHEN a.status = 'cancelled' THEN 'Cancelado' WHEN a.type = 'hold' THEN 'Em agendamento' WHEN a.type = 'reservation' THEN 'Reservado' WHEN a.type IN ('tolerance', 'blocked') THEN 'Tolerância' WHEN a.status = 'completed' THEN 'Realizado' WHEN a.status = 'not_completed' THEN 'Não realizado' ELSE 'Agendado' END";
    }

    public function transaction(array $operations, ?User $actor, string $session): array
    {
        return DB::transaction(function () use ($operations, $actor, $session): array {
            DB::table('application_locks')->where('name', 'data')->sharedLock()->first();
            $keys = array_column($operations, 'id');
            $existing = DB::table('appointments')->whereIn('public_id', $keys)->orderBy('id')->lockForUpdate()->get()->keyBy('public_id');
            $requestRecords = DB::table('service_requests')->whereIn('id', $existing->pluck('service_request_id')->filter()->all())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $requestVersions = $requestRecords->pluck('row_version', 'id')->all();
            $leases = DB::table('appointment_edit_locks')->whereIn('appointment_id', $existing->pluck('id'))->lockForUpdate()->get()->keyBy('appointment_id');
            foreach ($existing as $row) {
                $request = $requestRecords->get($row->service_request_id);
                $row->reference_code = ($request?->request_code ?: $request?->request_number) ?: match ($row->type) {
                    'hold' => 'A agendar', 'reservation' => 'Reserva', default => $row->closure_code ?? 'TOLERÂNCIA',
                };
                $row->outcome = Appointment::outcomeFor($row->status, $row->cancellation_type);
                $lease = $leases->get($row->id);
                $row->edit_expires_at = $lease?->expires_at;
                $row->edit_session_key = $lease?->session_key;
            }

            $changedRequests = [];
            $groupRequests = [];
            $dates = [];
            foreach ($operations as $operation) {
                $old = $existing->get($operation['id']);
                if ($operation['type'] === 'create') {
                    abort_if($old !== null, 409, 'Este registo já existe. Atualize a página.');
                    foreach (['data', 'horario', 'codigo'] as $field) {
                        if (empty($operation['data'][$field])) {
                            throw ValidationException::withMessages([$field => 'Indique a data, o horário e o tipo de marcação.']);
                        }
                    }
                } else {
                    abort_if(! $old || $old->deleted_at, 409, 'O registo foi eliminado noutra sessão.');
                    abort_if((int) ($operation['version'] ?? 0) !== (int) $old->row_version, 409, 'O registo foi alterado noutra sessão. Recarregue os dados antes de gravar.');
                    if (in_array($old->type, ['hold', 'reservation'], true)) {
                        abort_if($old->type === 'hold' && ((int) $old->created_by_user_id !== (int) $actor?->id || $old->session_key !== $session), 409, 'Este horário está reservado por outro utilizador.');
                        abort_if($old->hold_expires_at && CarbonImmutable::parse($old->hold_expires_at)->isPast(), 409, 'A reserva deste horário expirou. Escolha novamente um horário.');
                    }
                    abort_if($old->edit_expires_at && CarbonImmutable::parse($old->edit_expires_at)->isFuture() && $old->edit_session_key !== $session, 409, 'Este registo está a ser editado noutro posto.');
                    $dates[] = $old->service_date;
                }
                $dates[] = $operation['data']['data'] ?? $old?->service_date;
            }
            $this->lockDates(array_filter(array_unique($dates)));
            foreach ($operations as $operation) {
                if ($operation['type'] === 'delete') {
                    $old = $existing->get($operation['id']);
                    abort_unless(in_array($old->type, ['hold', 'reservation', 'tolerance'], true) || ($actor?->isAdministrator() ?? false), 403);
                    DB::table('appointments')->where('id', $old->id)->update(['deleted_at' => now(), 'row_version' => $old->row_version + 1, 'updated_at' => now()]);
                    $this->event($old->id, $actor, 'deleted', 'Marcação removida');
                    $this->changed();
                }
            }
            $changed = [];
            $validateOccupancy = [];
            foreach ($operations as $operation) {
                if ($operation['type'] === 'delete') {
                    continue;
                }
                $old = $existing->get($operation['id']);
                $input = $operation['data'] ?? [];
                $date = $input['data'] ?? $old?->service_date;
                $hours = $input['horario'] ?? (substr((string) $old?->starts_at, 0, 5).' - '.substr((string) $old?->ends_at, 0, 5));
                [$start, $end] = explode(' - ', $hours);
                if ($start >= $end || $start < '08:00' || $end > '14:00') {
                    throw ValidationException::withMessages(['horario' => 'Horário inválido.']);
                }
                $code = trim((string) ($input['codigo'] ?? $old?->reference_code));
                $type = Appointment::typeForCode($code);
                if ($old?->type === 'collection' && $type !== 'collection') {
                    throw ValidationException::withMessages(['codigo' => 'Um pedido confirmado não pode ser convertido numa reserva ou tolerância.']);
                }
                $outcome = array_key_exists('servico', $input) ? (string) ($input['servico'] ?? '') : (string) ($old?->outcome ?? '');
                $reason = array_key_exists('motivo', $input) ? (string) ($input['motivo'] ?? '') : ($old?->type === 'reservation' ? '' : (string) ($old?->resolution_reason ?? ''));
                if ($type === 'reservation') {
                    /* uma reserva exige o nome e o contacto da pessoa e só é válida até às 22h00 do dia em que é feita */
                    $previous = $old?->type === 'reservation' ? (json_decode((string) $old->resolution_reason, true) ?: []) : [];
                    $holder = ['nome' => trim((string) ($input['reservaNome'] ?? $previous['nome'] ?? '')), 'contacto' => trim((string) ($input['reservaContacto'] ?? $previous['contacto'] ?? ''))];
                    if ($holder['nome'] === '' || $holder['contacto'] === '') {
                        throw ValidationException::withMessages(['reservaNome' => 'Indique o nome e o contacto da pessoa que fica com a reserva.']);
                    }
                    if ($old?->type !== 'reservation' && now()->format('H:i') >= self::RESERVATION_UNTIL) {
                        throw ValidationException::withMessages(['codigo' => 'As reservas só podem ser feitas até às 22h00.']);
                    }
                    $reason = json_encode($holder, JSON_UNESCAPED_UNICODE);
                }
                if ($type !== 'collection' && $outcome !== '') {
                    throw ValidationException::withMessages(['servico' => 'Apenas os pedidos de recolha podem ser validados ou cancelados.']);
                }
                if (! in_array($outcome, ['', 'Sim', 'Não', 'Cancelado pelo Munícipe', 'Cancelado pelo Departamento', 'Outro'], true)) {
                    throw ValidationException::withMessages(['servico' => 'Estado do serviço inválido.']);
                }
                $workOrder = null;
                if (array_key_exists('ordemTrabalho', $input) && (self::hasWorkOrder() || trim((string) ($input['ordemTrabalho'] ?? '')) !== '')) {
                    if (! self::hasWorkOrder()) {
                        throw ValidationException::withMessages(['ordemTrabalho' => 'O servidor ainda não tem o campo N.º da Ordem de Trabalho. É preciso correr «php artisan migrate».']);
                    }
                    $workOrder = trim((string) ($input['ordemTrabalho'] ?? ''));
                    if ($type !== 'collection' && $workOrder !== '') {
                        throw ValidationException::withMessages(['ordemTrabalho' => 'Apenas os pedidos de recolha têm Ordem de Trabalho.']);
                    }
                }
                if (in_array($outcome, ['Não', 'Outro'], true) && trim($reason) === '') {
                    throw ValidationException::withMessages(['motivo' => 'Indique o motivo.']);
                }
                if (array_key_exists('servico', $input) && in_array($outcome, ['Sim', 'Não'], true) && $date > now()->toDateString()) {
                    throw ValidationException::withMessages(['servico' => 'A validação só fica disponível a partir do dia do serviço.']);
                }
                $newSlot = ! $old || $old->service_date !== $date || substr($old->starts_at, 0, 5) !== $start || substr($old->ends_at, 0, 5) !== $end || $old->status === 'cancelled';
                if ($newSlot) {
                    $this->validateDate($date);
                }
                if ($old && $old->type === 'collection') {
                    $editsApplicant = array_intersect(array_keys($input), [...array_keys(self::REQUEST_FIELDS), 'codigo', 'canal']) !== [];
                    $moves = array_intersect(array_keys($input), ['data', 'horario']) !== [];
                    $cancels = array_key_exists('servico', $input) && preg_match('/^cancelad|^outro$/iu', $outcome);
                    if (($editsApplicant || $moves || $cancels) && ($old->status !== 'confirmed' || $old->service_date < now()->toDateString())) {
                        throw ValidationException::withMessages(['data' => 'Só pode alterar pedidos agendados cuja data ainda não passou.']);
                    }
                }
                $status = preg_match('/^cancelad|^outro$/iu', $outcome) ? 'cancelled' : match ($type) {
                    'hold' => 'held', 'reservation' => 'reserved', default => match ($outcome) {
                        'Sim' => 'completed', 'Não' => 'not_completed', default => 'confirmed'
                    },
                };
                $group = (array_key_exists('grupo', $input) ? $input['grupo'] : $old?->booking_group_id) ?: null;
                if ($group) {
                    DB::table('booking_groups')->insertOrIgnore(['id' => $group, 'created_by_user_id' => $actor?->id, 'created_at' => now()]);
                }
                $requestId = $old?->service_request_id ?? ($group ? ($groupRequests[$group] ?? null) : null);
                if ($type === 'collection') {
                    $fields = [];
                    foreach (self::REQUEST_FIELDS as $field => $column) {
                        if (array_key_exists($field, $input)) {
                            $fields[$column] = $input[$field] ?? '';
                        }
                    }
                    if (array_key_exists('canal', $input) && self::hasChannel()) {
                        $fields['reception_channel'] = trim((string) $input['canal']) ?: null;
                    }
                    /* the Funchal Alerta code is optional; older clients still send it as «codigo» */
                    if (! array_key_exists('codigoFA', $input) && array_key_exists('codigo', $input) && ! in_array($code, ['Pedido', $requestRecords->get($requestId)?->request_number], true)) {
                        $fields['request_code'] = $code;
                    }
                    if (array_key_exists('request_code', $fields)) {
                        $fields['request_code'] = trim((string) $fields['request_code']) ?: null;
                    }
                    if ($old?->service_request_id && $fields !== []) {
                        $nextRequest = array_replace((array) $requestRecords->get($requestId), $fields);
                        foreach (['applicant_name', 'nif', 'phone', 'address', 'parish', 'requested_items'] as $required) {
                            if (trim((string) ($nextRequest[$required] ?? '')) === '') {
                                throw ValidationException::withMessages(['data' => 'Preencha os campos obrigatórios do pedido.']);
                            }
                        }
                    }
                    if (! $requestId) {
                        $isBank = (bool) ($input['bdp'] ?? $old?->is_bank ?? false);
                        if ($actor && ! $isBank && ($input['conditions_informed'] ?? false) !== true) {
                            throw ValidationException::withMessages(['conditions_informed' => 'Confirme que o munícipe foi informado de todas as condições do serviço.']);
                        }
                        foreach (['nome', 'nif', 'telefone', 'morada', 'freguesia', 'objetos'] as $required) {
                            if (trim((string) ($input[$required] ?? '')) === '') {
                                throw ValidationException::withMessages([$required => 'Preencha os campos obrigatórios do pedido.']);
                            }
                        }
                        $confirmation = $actor && ! $isBank ? ['conditions_informed_at' => now(), 'conditions_informed_by_user_id' => $actor->id] : [];
                        $requestId = ServiceRequest::query()->create($fields + $confirmation + ['request_number' => app(RequestNumberService::class)->next(), 'submitted_at' => now(), 'submission_channel' => $actor ? 'staff' : 'public', 'created_by_user_id' => $actor?->id, 'created_at' => now(), 'updated_at' => now()])->id;
                        $changedRequests[$requestId] = true;
                    } elseif ($fields !== []) {
                        if ($old?->service_request_id) {
                            abort_if((int) ($operation['request_version'] ?? 0) !== (int) ($requestVersions[$requestId] ?? 0), 409, 'Os dados deste pedido foram alterados noutro horário do mesmo grupo. Recarregue o registo.');
                        }
                        $requestValues = $fields + ['updated_at' => now()];
                        if (! isset($changedRequests[$requestId])) {
                            $requestValues['row_version'] = (int) ($requestVersions[$requestId] ?? 1) + 1;
                            $changedRequests[$requestId] = true;
                        }
                        DB::table('service_requests')->where('id', $requestId)->update($requestValues);
                    }
                }
                if ($group && $requestId) {
                    $groupRequests[$group] = $requestId;
                }
                $expires = match ($type) {
                    'hold' => now()->addMinutes(6),
                    'reservation' => $old?->type === 'reservation' ? $old->hold_expires_at : now()->setTimeFromTimeString(self::RESERVATION_UNTIL.':00'),
                    default => null,
                };
                $action = ! $old ? 'created' : ($old->type === 'hold' && $type === 'collection' ? 'booked' : ($old->service_date !== $date || substr($old->starts_at, 0, 5) !== $start ? 'rescheduled' : ($old->outcome !== $outcome ? 'validated' : 'updated')));
                $messages = ['created' => match ($type) {
                    'hold' => 'Horário selecionado', 'reservation' => 'Reserva registada', 'tolerance' => 'Tolerância registada', default => 'Pedido registado'
                }, 'booked' => 'Agendado', 'rescheduled' => 'Reagendado', 'validated' => 'Serviço atualizado: '.$outcome.($reason ? ' — '.$reason : '').($outcome === 'Sim' && $workOrder ? ' · N.º da Ordem de Trabalho: '.$workOrder : ''), 'updated' => $workOrder !== null && $workOrder !== (string) ($old?->work_order_number ?? '') ? 'N.º da Ordem de Trabalho: '.($workOrder !== '' ? $workOrder : '(retirado)') : 'Dados atualizados'];
                $message = $messages[$action].' em '.now()->format('d/m/Y H:i:s').' por '.($actor?->username ?? 'pedido_publico');
                if ($action === 'rescheduled') {
                    $message .= ' ('.$old->service_date.' '.substr($old->starts_at, 0, 5).' → '.$date.' '.$start.')';
                }
                $values = [
                    'public_id' => $operation['id'], 'service_request_id' => $requestId,
                    'service_date' => $date, 'starts_at' => $start.':00', 'ends_at' => $end.':00',
                    'type' => $type, 'status' => $status,
                    'closure_code' => in_array($type, ['tolerance', 'blocked'], true) ? $code : null,
                    'cancellation_type' => match ($outcome) {
                        'Cancelado pelo Munícipe' => 'citizen', 'Cancelado pelo Departamento' => 'department', 'Outro' => 'other', default => null,
                    },
                    'resolution_reason' => $reason,
                    'registered_at' => ! $old || $old->type !== $type ? now() : $old->registered_at,
                    'hold_expires_at' => $expires, 'session_key' => $type === 'hold' ? $session : null,
                    'booking_group_id' => $group,
                    'exception_reason' => $input['excecao'] ?? $old?->exception_reason,
                    'is_bank' => $input['bdp'] ?? $old?->is_bank ?? false,
                    'row_version' => ($old?->row_version ?? 0) + 1, 'updated_at' => now(),
                ];
                if ($workOrder !== null) {
                    $values['work_order_number'] = $workOrder !== '' ? $workOrder : null;
                }
                if ($old?->type === 'reservation' && $type === 'hold') {
                    $values['created_by_user_id'] = $actor?->id;
                }
                if ($old) {
                    $id = $old->id;
                    DB::table('appointments')->where('id', $id)->update($values);
                } else {
                    $id = DB::table('appointments')->insertGetId($values + ['created_by_user_id' => $actor?->id, 'created_at' => now()]);
                }
                if ($newSlot && $status !== 'cancelled') {
                    $validateOccupancy[] = $id;
                }
                $this->event($id, $actor, $action, $message);
                $this->changed();
                $changed[] = $operation['id'];
            }
            foreach ($validateOccupancy as $id) {
                $row = DB::table('appointments')->find($id);
                $conflict = $this->activeAppointments()->where('a.id', '!=', $id)->where('a.service_date', $row->service_date)
                    ->where('a.status', '!=', 'cancelled')->where('a.starts_at', '<', $row->ends_at)->where('a.ends_at', '>', $row->starts_at)->lockForUpdate()->first(['a.id']);
                abort_if($conflict !== null, 409, 'Este horário acabou de ser ocupado noutro posto. Escolha outro horário.');
                $busy = $this->occupied($row->service_date, lock: true);
                if (count($busy) > (int) ($this->settings()['limiteDia'] ?? 5) && ! $row->exception_reason && $row->type !== 'tolerance') {
                    throw ValidationException::withMessages(['excecao' => 'Este dia atingiu o limite diário. Confirme o uso de um horário de exceção.']);
                }
            }

            return ['data' => $changed ? $this->rows($this->query()->where(fn (Builder $query) => $query->whereIn('a.public_id', $changed)->orWhereIn('a.service_request_id', array_keys($changedRequests)))) : [], 'deleted' => array_values(array_column(array_filter($operations, fn (array $op): bool => $op['type'] === 'delete'), 'id')), 'revision' => $this->revision()];
        }, attempts: 3);
    }

    public function validateDate(string $date): void
    {
        $day = CarbonImmutable::parse($date);
        $config = $this->settings();
        if ($day->isWeekend() || $date <= now()->toDateString() || $date < ($config['agendaDesde'] ?? '2000-01-01') || $date > ($config['agendaAte'] ?? now()->addYear()->toDateString()) || DB::table('holidays')->where('holiday_date', $date)->exists()) {
            throw ValidationException::withMessages(['data' => 'A data selecionada não está aberta para agendamento.']);
        }
    }

    public function lockDates(array $dates): void
    {
        sort($dates);
        foreach ($dates as $date) {
            DB::table('service_days')->insertOrIgnore(['date' => $date]);
        }
        DB::table('service_days')->whereIn('date', $dates)->orderBy('date')->lockForUpdate()->get();
    }

    public function occupied(string $date, bool $lock = false): array
    {
        $query = $this->activeAppointments()->where('a.service_date', $date)->where('a.status', '!=', 'cancelled');
        if ($lock) {
            $query->lockForUpdate();
        }
        $rows = $query->get(['a.starts_at', 'a.ends_at']);
        $hours = [];
        foreach ($rows as $row) {
            for ($hour = (int) substr($row->starts_at, 0, 2); $hour < (int) substr($row->ends_at, 0, 2); $hour++) {
                $hours[$hour] = true;
            }
        }

        return array_keys($hours);
    }

    private function event(int $appointmentId, ?User $actor, string $action, string $message): void
    {
        AppointmentEvent::query()->create(['appointment_id' => $appointmentId, 'actor_user_id' => $actor?->id, 'event_type' => $action, 'occurred_at' => now(), 'message' => $message]);
    }

    public function referenceSql(): string
    {
        return "COALESCE(NULLIF(r.request_code, ''), r.request_number, CASE a.type WHEN 'hold' THEN 'A agendar' WHEN 'reservation' THEN 'Reserva' ELSE COALESCE(a.closure_code, 'TOLERÂNCIA') END)";
    }

    public function outcomeSql(): string
    {
        return "CASE a.status WHEN 'completed' THEN 'Sim' WHEN 'not_completed' THEN 'Não' WHEN 'cancelled' THEN CASE a.cancellation_type WHEN 'citizen' THEN 'Cancelado pelo Munícipe' WHEN 'department' THEN 'Cancelado pelo Departamento' ELSE 'Outro' END ELSE '' END";
    }
}
