<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AgendaService
{
    public const REQUEST_FIELDS = ['codigo' => 'request_code', 'nome' => 'applicant_name', 'nif' => 'nif', 'telefone' => 'phone', 'email' => 'email', 'morada' => 'address', 'freguesia' => 'parish', 'objetos' => 'requested_items', 'obs' => 'notes'];

    public function query(): Builder
    {
        return DB::table('appointments as a')
            ->leftJoin('service_requests as r', 'r.id', '=', 'a.service_request_id')->leftJoin('users as editor', 'editor.id', '=', 'a.edit_owner_user_id')
            ->whereNull('a.deleted_at')->whereNotNull('a.record_key')
            ->where(function (Builder $query) {
                $query->whereNull('a.hold_expires_at')->orWhere('a.hold_expires_at', '>', now());
            });
    }

    public function rows(Builder $query, bool $detail = true): array
    {
        $columns = $detail ? ['a.*'] : array_map(fn (string $column): string => 'a.'.$column, ['record_key', 'service_date', 'starts_at', 'ends_at', 'reference_code', 'outcome', 'operator_login', 'registered_at', 'hold_expires_at', 'session_key', 'group_key', 'is_bank', 'exception_reason', 'updated_at', 'created_at', 'row_version', 'source_reference', 'edit_expires_at', 'edit_session_key', 'edit_owner_user_id']);
        array_push($columns, 'r.applicant_name as display_name', 'r.row_version as request_version', 'editor.name as editor_name');
        if ($detail) {
            foreach (self::REQUEST_FIELDS as $column) {
                $columns[] = 'r.'.$column;
            }
        }

        return $query->select($columns)->get()->map(fn (object $row): array => $this->serialize($row, $detail))->all();
    }

    public function serialize(object $row, bool $detail = true): array
    {
        $result = [
            'id' => $row->record_key,
            'data' => $row->service_date,
            'horario' => substr((string) $row->starts_at, 0, 5).' - '.substr((string) $row->ends_at, 0, 5),
            'codigo' => $row->reference_code,
            'servico' => $row->outcome,
            'utilizador' => $row->operator_login ?? '',
            'dataRegisto' => $row->registered_at ?? '',
            'ate' => $row->hold_expires_at ? CarbonImmutable::parse($row->hold_expires_at)->getTimestampMs() : null,
            'sid' => $row->session_key,
            'grupo' => $row->group_key,
            'bdp' => (bool) $row->is_bank,
            'excecao' => $row->exception_reason ?? '',
            '_c' => $row->record_key,
            '_m' => CarbonImmutable::parse($row->updated_at)->getTimestampMs(),
            '_t0' => CarbonImmutable::parse($row->created_at)->getTimestampMs(),
            '_version' => (int) $row->row_version,
            '_request_version' => (int) ($row->request_version ?? 0),
            '_acc' => $row->source_reference !== null,
            '_lock' => $row->edit_expires_at && CarbonImmutable::parse($row->edit_expires_at)->isFuture() ? [
                'sid' => $row->edit_session_key, 'por' => $row->edit_owner_user_id,
                'nome' => $row->editor_name ?? '',
            ] : null,
        ];
        if (! $detail && isset($row->display_name)) {
            $result['nome'] = $row->display_name;
        }
        if ($detail) {
            foreach (self::REQUEST_FIELDS as $field => $column) {
                $result[$field] = (string) ($row->$column ?? ($field === 'codigo' ? $row->reference_code : ''));
            }
            $result['codigo'] = $row->reference_code;
            $result['motivo'] = $row->outcome_reason ?? '';
            $result['historico'] = $row->history_text ?? '';
            $result['_detail'] = true;
        }

        return $result;
    }

    public function find(string $key): array
    {
        $row = $this->rows($this->query()->where('a.record_key', $key));
        abort_if($row === [], 404, 'Registo não encontrado.');

        return $row[0];
    }

    public function settings(): array
    {
        return DB::table('application_settings')->whereNotIn('key', ['api_storage_initialized'])
            ->get()->mapWithKeys(fn (object $row): array => [$row->key => json_decode($row->value, true)])->all();
    }

    public function revision(): int
    {
        return (int) DB::table('application_changes')->max('id');
    }

    public function changed(string $resource, ?string $key = null): void
    {
        DB::table('application_changes')->insert(['resource' => $resource, 'record_key' => $key, 'created_at' => now()]);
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
            $query->where('a.reference_code', $filters['code']);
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
            } elseif (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $text)) {
                try {
                    $query->where('a.service_date', CarbonImmutable::createFromFormat('!d/m/Y', $text)->toDateString());
                } catch (\Throwable) {
                    $query->whereRaw('1 = 0');
                }
            } else {
                $query->where(function (Builder $sub) use ($text) {
                    foreach (['a.reference_code', 'a.operator_login', 'r.applicant_name', 'r.address', 'r.parish', 'r.requested_items', 'r.notes', 'r.phone', 'r.email'] as $column) {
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
        return "CASE WHEN a.status = 'cancelled' THEN 'Cancelado' WHEN a.type = 'hold' THEN 'Em agendamento' WHEN a.type = 'reservation' THEN 'Reservado' WHEN a.type IN ('tolerance', 'blocked') THEN 'Tolerância' WHEN a.outcome = 'Sim' THEN 'Realizado' WHEN a.outcome = 'Não' THEN 'Não realizado' ELSE 'Agendado' END";
    }

    public function transaction(array $operations, ?User $actor, string $session): array
    {
        return DB::transaction(function () use ($operations, $actor, $session): array {
            DB::table('application_settings')->where('key', 'system.data_lock')->sharedLock()->first();
            $keys = array_column($operations, 'id');
            $existing = DB::table('appointments')->whereIn('record_key', $keys)->orderBy('id')->lockForUpdate()->get()->keyBy('record_key');
            $requestRecords = DB::table('service_requests')->whereIn('id', $existing->pluck('service_request_id')->filter()->all())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $requestVersions = $requestRecords->pluck('row_version', 'id')->all();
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
                    $this->event($old->id, $old->service_request_id, $actor, 'deleted', 'Marcação removida');
                    $this->changed('agenda', $operation['id']);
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
                $type = match ($code) {
                    'A agendar' => 'hold', 'Reserva' => 'reservation', 'TOLERÂNCIA' => 'tolerance', default => 'collection'
                };
                if ($old?->type === 'collection' && $type !== 'collection') {
                    throw ValidationException::withMessages(['codigo' => 'Um pedido confirmado não pode ser convertido numa reserva ou tolerância.']);
                }
                $outcome = array_key_exists('servico', $input) ? (string) ($input['servico'] ?? '') : (string) ($old?->outcome ?? '');
                $reason = array_key_exists('motivo', $input) ? (string) ($input['motivo'] ?? '') : (string) ($old?->outcome_reason ?? '');
                if (! in_array($outcome, ['', 'Sim', 'Não', 'Cancelado pelo Munícipe', 'Cancelado pelo Departamento', 'Outro'], true)) {
                    throw ValidationException::withMessages(['servico' => 'Estado do serviço inválido.']);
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
                    $editsApplicant = array_intersect(array_keys($input), array_keys(self::REQUEST_FIELDS)) !== [];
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
                $group = $input['grupo'] ?? $old?->group_key;
                $requestId = $old?->service_request_id ?? ($group ? ($groupRequests[$group] ?? null) : null);
                if ($type === 'collection') {
                    $fields = [];
                    foreach (self::REQUEST_FIELDS as $field => $column) {
                        if (array_key_exists($field, $input)) {
                            $fields[$column] = $input[$field] ?? '';
                        }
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
                        foreach (['nome', 'nif', 'telefone', 'morada', 'freguesia', 'objetos'] as $required) {
                            if (trim((string) ($input[$required] ?? '')) === '') {
                                throw ValidationException::withMessages([$required => 'Preencha os campos obrigatórios do pedido.']);
                            }
                        }
                        $requestId = DB::table('service_requests')->insertGetId($fields + ['status' => 'received', 'service_type' => 'Remoção a pedido', 'submitted_at' => now(), 'created_by_user_id' => $actor?->id, 'created_at' => now(), 'updated_at' => now()]);
                        $changedRequests[$requestId] = true;
                    } else {
                        if ($old?->service_request_id && $fields !== []) {
                            abort_if((int) ($operation['request_version'] ?? 0) !== (int) ($requestVersions[$requestId] ?? 0), 409, 'Os dados deste pedido foram alterados noutro horário do mesmo grupo. Recarregue o registo.');
                        }
                        $requestValues = $fields + ['status' => $status, 'updated_at' => now()];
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
                    'reservation' => $old?->type === 'reservation' ? $old->hold_expires_at : now()->addHour(),
                    default => null,
                };
                $action = ! $old ? 'created' : ($old->type === 'hold' && $type === 'collection' ? 'booked' : ($old->service_date !== $date || substr($old->starts_at, 0, 5) !== $start ? 'rescheduled' : ($old->outcome !== $outcome ? 'validated' : 'updated')));
                $messages = ['created' => match ($type) {
                    'hold' => 'Horário selecionado', 'reservation' => 'Reserva registada', 'tolerance' => 'Tolerância registada', default => 'Pedido registado'
                }, 'booked' => 'Agendado', 'rescheduled' => 'Reagendado', 'validated' => 'Serviço atualizado: '.$outcome.($reason ? ' — '.$reason : ''), 'updated' => 'Dados atualizados'];
                $message = $messages[$action].' em '.now()->format('d/m/Y H:i:s').' por '.($actor?->username ?? 'pedido_publico');
                if ($action === 'rescheduled') {
                    $message .= ' ('.$old->service_date.' '.substr($old->starts_at, 0, 5).' → '.$date.' '.$start.')';
                }
                $values = [
                    'record_key' => $operation['id'], 'service_request_id' => $requestId,
                    'service_date' => $date, 'starts_at' => $start.':00', 'ends_at' => $end.':00',
                    'reference_code' => $code, 'type' => $type, 'status' => $status,
                    'outcome' => $outcome, 'outcome_reason' => $reason,
                    'operator_login' => $old?->operator_login ?: ($actor?->username ?? 'pedido_publico'),
                    'registered_at' => ! $old || $old->type !== $type ? now() : $old->registered_at,
                    'history_text' => trim(($old?->history_text ?? '')."\n\n".$message),
                    'hold_expires_at' => $expires, 'session_key' => $type === 'hold' ? $session : null,
                    'group_key' => array_key_exists('grupo', $input) ? $input['grupo'] : $old?->group_key,
                    'exception_reason' => $input['excecao'] ?? $old?->exception_reason,
                    'is_bank' => $input['bdp'] ?? $old?->is_bank ?? false,
                    'row_version' => ($old?->row_version ?? 0) + 1, 'updated_at' => now(),
                ];
                if ($old?->type === 'reservation' && $type === 'hold') {
                    $values['created_by_user_id'] = $actor?->id;
                    $values['operator_login'] = $actor?->username;
                }
                if ($old) {
                    $id = $old->id;
                    DB::table('appointments')->where('id', $id)->update($values);
                } else {
                    $id = DB::table('appointments')->insertGetId($values + ['created_by_user_id' => $actor?->id, 'created_at' => now()]);
                }
                DB::table('appointment_slots')->where('appointment_id', $id)->delete();
                $slotIds = DB::table('schedule_slots')->where('service_date', $date)->where('starts_at', '>=', $start.':00')->where('starts_at', '<', $end.':00')->pluck('id');
                foreach ($slotIds as $slotId) {
                    DB::table('appointment_slots')->insert(['appointment_id' => $id, 'schedule_slot_id' => $slotId, 'created_at' => now(), 'updated_at' => now()]);
                }
                if ($newSlot && $status !== 'cancelled') {
                    $validateOccupancy[] = $id;
                }
                $this->event($id, $requestId, $actor, $action, $message);
                $this->changed('agenda', $operation['id']);
                $changed[] = $operation['id'];
            }
            foreach ($validateOccupancy as $id) {
                $row = DB::table('appointments')->find($id);
                $conflict = $this->query()->where('a.id', '!=', $id)->where('a.service_date', $row->service_date)
                    ->where('a.status', '!=', 'cancelled')->where('a.starts_at', '<', $row->ends_at)->where('a.ends_at', '>', $row->starts_at)->exists();
                abort_if($conflict, 409, 'Este horário acabou de ser ocupado noutro posto. Escolha outro horário.');
                $busy = $this->occupied($row->service_date);
                if (count($busy) > (int) ($this->settings()['limiteDia'] ?? 5) && ! $row->exception_reason && $row->type !== 'tolerance') {
                    throw ValidationException::withMessages(['excecao' => 'Este dia atingiu o limite diário. Confirme o uso de um horário de exceção.']);
                }
            }

            return ['data' => $changed ? $this->rows($this->query()->where(fn (Builder $query) => $query->whereIn('a.record_key', $changed)->orWhereIn('a.service_request_id', array_keys($changedRequests)))) : [], 'deleted' => array_values(array_column(array_filter($operations, fn (array $op): bool => $op['type'] === 'delete'), 'id')), 'revision' => $this->revision()];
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
            for ($hour = 8; $hour < 14; $hour++) {
                DB::table('schedule_slots')->insertOrIgnore(['service_date' => $date, 'starts_at' => sprintf('%02d:00:00', $hour), 'ends_at' => sprintf('%02d:00:00', $hour + 1), 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        DB::table('schedule_slots')->whereIn('service_date', $dates)->orderBy('service_date')->orderBy('starts_at')->lockForUpdate()->get();
    }

    public function occupied(string $date): array
    {
        $rows = $this->query()->where('a.service_date', $date)->where('a.status', '!=', 'cancelled')->get(['a.starts_at', 'a.ends_at']);
        $hours = [];
        foreach ($rows as $row) {
            for ($hour = (int) substr($row->starts_at, 0, 2); $hour < (int) substr($row->ends_at, 0, 2); $hour++) {
                $hours[$hour] = true;
            }
        }

        return array_keys($hours);
    }

    private function event(int $appointmentId, ?int $requestId, ?User $actor, string $action, string $message): void
    {
        DB::table('request_events')->insert(['appointment_id' => $appointmentId, 'service_request_id' => $requestId, 'actor_user_id' => $actor?->id, 'event_type' => $action, 'event_at' => now(), 'payload' => json_encode(['message' => $message], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now()]);
    }
}
