<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DataImportService
{
    private const HOURS = [
        ['08:00', '09:00'], ['09:00', '10:00'], ['10:00', '11:00'],
        ['11:00', '12:00'], ['12:00', '13:00'], ['13:00', '14:00'],
    ];

    public function dryRun(array $document): array
    {
        $data = $this->data($document);
        $counts = [];
        foreach (['agend', 'feriados', 'impressoes', 'utilizadores', 'alertas'] as $section) {
            $counts[$section] = count($data[$section]);
        }

        $counts['service_requests'] = 0;
        $counts['non_request_appointments'] = 0;
        $unmappedTimes = [];
        $idErrors = 0;

        foreach ($data['agend'] as $row) {
            if (! is_array($row) || ! is_scalar($row['id'] ?? null)) {
                $idErrors++;

                continue;
            }
            if ($this->isNonRequest($row)) {
                $counts['non_request_appointments']++;
            } else {
                $counts['service_requests']++;
            }
            if (! $this->validDate($row['data'] ?? null) || ! $this->slotRange($row['horario'] ?? null)) {
                $unmappedTimes[] = $row['id'];
            }
        }

        return [
            'counts' => $counts,
            'unmapped_time_row_ids' => $unmappedTimes,
            'invalid_agenda_ids' => $idErrors,
            'will_import_settings' => count($this->safeSettings($data['config'] ?? [])),
        ];
    }

    public function import(array $document, bool $preserveEdits = false): array
    {
        $data = $this->data($document);
        $preview = $this->dryRun($document);
        if ($preview['invalid_agenda_ids'] || $preview['unmapped_time_row_ids']) {
            throw ValidationException::withMessages([
                'file' => 'O ficheiro contém linhas de agenda sem identificador ou horário reconhecido. Execute primeiro em modo de pré-visualização e corrija o ficheiro.',
            ]);
        }

        return DB::transaction(function () use ($data, $preview, $preserveEdits): array {
            DB::table('application_locks')->where('name', 'data')->lockForUpdate()->first();
            $counts = ['operators' => 0, 'service_requests' => 0, 'appointments' => 0, 'holidays' => 0, 'print_logs' => 0, 'appointment_events' => 0, 'settings' => 0, 'announcements' => 0, 'maintained' => 0, 'expired_skipped' => 0];
            foreach ($data['utilizadores'] as $row) {
                $existing = DB::table('users')->where('username', mb_strtolower(trim($row['utilizador'])))->first();
                if ($this->maintained($existing?->is_operator ? $existing : null, $preserveEdits)) {
                    $counts['maintained']++;

                    continue;
                }
                abort_if(DB::table('users')->where('public_id', $row['id'])->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))->exists(), 422, 'Identificador de utilizador já atribuído a outro login.');
                $email = $this->nullableString($row['email'] ?? null);
                abort_if($email && DB::table('users')->where('email', $email)->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))->exists(), 422, 'Email já atribuído a outro login.');
                $user = $this->identity($row['utilizador'], $row['nome'] ?? null, $row['email'] ?? null);
                DB::table('users')->where('id', $user)->update([
                    'public_id' => str_starts_with((string) $row['id'], 'json-user:') && $existing ? $existing->public_id : $row['id'], 'is_operator' => true,
                    'name' => str_starts_with((string) $row['id'], 'json-user:') && $existing ? $existing->name : ($this->nullableString($row['nome'] ?? null) ?? $row['utilizador']),
                    'email' => str_starts_with((string) $row['id'], 'json-user:') && $existing ? $existing->email : $this->nullableString($row['email'] ?? null),
                    'row_version' => ($existing?->row_version ?? 0) + 1, 'imported_version' => ($existing?->row_version ?? 0) + 1,
                    'updated_at' => now(),
                ]);
                $counts['operators']++;
            }
            foreach ($data['feriados'] as $row) {
                $old = DB::table('holidays')->where('public_id', $row['id'])->first() ?? DB::table('holidays')->where('holiday_date', $row['data'])->first();
                if ($this->maintained($old, $preserveEdits)) {
                    $counts['maintained']++;

                    continue;
                }
                $this->upsert('holidays', $row, ['holiday_date' => $row['data'], 'description' => $row['desc'] ?? 'Feriado'], $old);
                $counts['holidays']++;
            }
            $groupRequests = [];
            foreach ($data['agend'] as $row) {
                $old = DB::table('appointments')->where('public_id', $row['id'])->first();
                $request = $old?->service_request_id ? DB::table('service_requests')->find($old->service_request_id) : null;
                if ($this->maintained($old, $preserveEdits) || $this->maintained($request, $preserveEdits)) {
                    if (! empty($row['grupo']) && $old->service_request_id) {
                        $groupRequests[$row['grupo']] = $old->service_request_id;
                    }
                    $counts['maintained']++;

                    continue;
                }
                $state = $this->appointmentState($row);
                abort_if($old?->service_request_id && $state['type'] !== 'collection', 422, 'Um pedido confirmado não pode ser substituído por uma reserva ou tolerância.');
                if (in_array($state['type'], ['hold', 'reservation'], true) && $state['appointment_status'] === 'expired') {
                    $counts['expired_skipped']++;

                    continue;
                }
                $date = $row['data'];
                DB::table('service_days')->insertOrIgnore(['date' => $date]);
                $group = ($row['grupo'] ?? null) ?: null;
                $actor = $this->identity($row['utilizador'] ?? null);
                if ($group) {
                    DB::table('booking_groups')->insertOrIgnore(['id' => $group, 'created_by_user_id' => $actor, 'created_at' => now()]);
                }
                $requestId = null;
                if (! $this->isNonRequest($row)) {
                    $requestId = $old?->service_request_id ?? ($group ? ($groupRequests[$group] ?? null) : null);
                    $fields = [];
                    foreach (AgendaService::REQUEST_FIELDS as $field => $column) {
                        $fields[$column] = $this->nullableString($row[$field] ?? null);
                    }
                    $fields['applicant_name'] ??= '[Sem nome no ficheiro]';
                    $fields['request_code'] = $this->funchalAlertCode($row);
                    $fields += ['submitted_at' => $this->timestamp($row['dataRegisto'] ?? null), 'submission_channel' => ($row['utilizador'] ?? '') === 'pedido_publico' ? 'public' : 'imported', 'updated_at' => now()];
                    if ($requestId) {
                        $version = (int) DB::table('service_requests')->where('id', $requestId)->value('row_version') + 1;
                        DB::table('service_requests')->where('id', $requestId)->update($fields + ['row_version' => $version, 'imported_version' => $version]);
                    } else {
                        $number = $this->freeRequestNumber($row['numero'] ?? null) ?? app(RequestNumberService::class)->next(isset($fields['submitted_at']) ? CarbonImmutable::parse($fields['submitted_at']) : null);
                        $requestId = DB::table('service_requests')->insertGetId($fields + ['request_number' => $number, 'imported_version' => 1, 'created_by_user_id' => $actor, 'created_at' => $this->createdAt($row['_t0'] ?? null)]);
                    }
                    if ($group) {
                        $groupRequests[$group] = $requestId;
                    }
                    $counts['service_requests']++;
                }
                $outcome = $row['servico'] ?? '';
                [$start, $end] = $this->slotRange($row['horario']);
                $id = $this->upsert('appointments', $row, [
                    'service_request_id' => $requestId, 'service_date' => $date, 'starts_at' => $start.':00', 'ends_at' => $end.':00',
                    'type' => $state['type'], 'status' => $state['appointment_status'],
                    'cancellation_type' => match ($outcome) {
                        'Cancelado pelo Munícipe' => 'citizen', 'Cancelado pelo Departamento' => 'department', 'Outro' => 'other', default => $state['appointment_status'] === 'cancelled' ? 'other' : null,
                    },
                    'resolution_reason' => $this->nullableString($row['motivo'] ?? null),
                    'closure_code' => in_array($state['type'], ['tolerance', 'blocked'], true) ? $row['codigo'] : null,
                    'registered_at' => $this->timestamp($row['dataRegisto'] ?? null), 'hold_expires_at' => $state['hold_expires_at'], 'session_key' => $row['sid'] ?? null,
                    'booking_group_id' => $group, 'is_bank' => (bool) ($row['bdp'] ?? false), 'exception_reason' => $row['excecao'] ?? null,
                    'imported_from_access' => ! empty($row['_acc']),
                    'created_by_user_id' => $actor, 'deleted_at' => null,
                ], $old);
                $history = trim((string) ($row['historico'] ?? ''));
                DB::table('appointment_events')->where('appointment_id', $id)->delete();
                if ($history !== '') {
                    DB::table('appointment_events')->insert(['appointment_id' => $id, 'actor_user_id' => $actor, 'event_type' => 'imported', 'message' => $history, 'occurred_at' => $this->timestamp($row['dataRegisto'] ?? null) ?? now()]);
                    $counts['appointment_events']++;
                }
                $counts['appointments']++;
            }
            foreach ($data['impressoes'] as $row) {
                $old = DB::table('print_logs')->where('public_id', $row['id'])->first();
                if ($this->maintained($old, $preserveEdits)) {
                    $counts['maintained']++;

                    continue;
                }
                $date = $this->validDate($row['data'] ?? null) ? $row['data'] : null;
                if ($date) {
                    DB::table('service_days')->insertOrIgnore(['date' => $date]);
                }
                $documentId = $row['documento'] ?? null;
                if ($documentId && ! DB::table('documents')->where('id', $documentId)->where('service_date', $date)->where('kind', 'service_sheet')->exists()) {
                    $documentId = null;
                }
                $this->upsert('print_logs', $row, [
                    'printed_date' => $date, 'printed_at' => $this->timestamp($row['em'] ?? null), 'file_name' => $this->nullableString($row['ficheiro'] ?? null),
                    'location' => $row['onde'] ?? null, 'user_id' => $this->identity($row['por'] ?? null), 'document_id' => $documentId,
                ], $old);
                $counts['print_logs']++;
            }
            foreach ($this->safeSettings($data['config'] ?? []) as $key => $value) {
                $old = DB::table('application_settings')->where('key', $key)->first();
                if ($this->maintained($old, $preserveEdits)) {
                    $counts['maintained']++;

                    continue;
                }
                $version = ($old?->row_version ?? 0) + 1;
                DB::table('application_settings')->updateOrInsert(['key' => $key], [
                    'value' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'row_version' => $version, 'imported_version' => $version,
                    'created_at' => $old?->created_at ?? now(), 'updated_at' => now(),
                ]);
                $counts['settings']++;
            }
            foreach ($data['alertas'] as $row) {
                $old = DB::table('announcements')->where('public_id', $row['id'])->first();
                if ($this->maintained($old, $preserveEdits)) {
                    $counts['maintained']++;

                    continue;
                }
                $this->upsert('announcements', $row, [
                    'message' => $row['texto'] ?? $row['mensagem'] ?? $row['message'] ?? '', 'starts_on' => ($row['inicio'] ?? '') ?: null,
                    'ends_on' => ($row['fim'] ?? '') ?: null, 'important' => (bool) ($row['importante'] ?? false),
                    'created_by_user_id' => $this->identity($row['autor'] ?? null, $row['autorNome'] ?? null),
                ], $old);
                $counts['announcements']++;
            }
            app(AgendaService::class)->changed();

            app(RequestNumberService::class)->synchronise();

            return ['imported' => $counts, 'preview' => $preview];
        }, attempts: 3);
    }

    private function maintained(?object $row, bool $preserveEdits): bool
    {
        return $preserveEdits && $row && ($row->imported_version === null || $row->row_version > $row->imported_version);
    }

    private function upsert(string $table, array $row, array $values, ?object $old): int
    {
        $values += ['public_id' => $row['id'], 'row_version' => ($old?->row_version ?? 0) + 1, 'imported_version' => ($old?->row_version ?? 0) + 1, 'updated_at' => now()];
        if ($old) {
            DB::table($table)->where('id', $old->id)->update($values);

            return $old->id;
        }

        return DB::table($table)->insertGetId($values + ['created_at' => $this->createdAt($row['_t0'] ?? null)]);
    }

    private function identity(?string $username, ?string $name = null, ?string $email = null): ?int
    {
        $username = mb_strtolower(trim((string) $username));
        if ($username === '' || $username === 'pedido_publico') {
            return null;
        }

        return User::query()->firstOrCreate(['username' => $username], ['name' => $name ?: $username, 'email' => $email ?: null])->id;
    }

    private function data(array $document): array
    {
        if (! is_array($document['dados'] ?? null)) {
            throw ValidationException::withMessages(['file' => 'O JSON não contém o objeto dados esperado.']);
        }
        $data = $document['dados'];
        foreach (['agend', 'feriados', 'impressoes', 'utilizadores', 'alertas'] as $section) {
            if (! array_key_exists($section, $data)) {
                $data[$section] = [];
            }
            if (! is_array($data[$section] ?? null) || ! array_is_list($data[$section])) {
                throw ValidationException::withMessages(['file' => "A secção dados.{$section} tem um formato inválido."]);
            }
        }

        foreach (['agend', 'feriados', 'impressoes', 'utilizadores', 'alertas'] as $section) {
            foreach ($data[$section] as &$record) {
                if (! is_array($record)) {
                    throw ValidationException::withMessages(['file' => 'Cada registo deve ser um objeto.']);
                }
                if (array_key_exists('id', $record)) {
                    if ((! is_string($record['id']) && ! is_int($record['id'])) || strlen((string) $record['id']) > 80) {
                        throw ValidationException::withMessages(['file' => 'Identificador de registo inválido.']);
                    }
                    $record['id'] = (string) $record['id'];
                }
            }
            unset($record);
        }
        $operatorLogins = [];
        foreach ($data['utilizadores'] as $operator) {
            $operatorLogins[mb_strtolower(trim((string) ($operator['utilizador'] ?? '')))] = true;
        }
        foreach ($data['agend'] as $appointment) {
            $login = mb_strtolower(trim((string) ($appointment['utilizador'] ?? '')));
            if ($login !== '' && $login !== 'pedido_publico' && ! isset($operatorLogins[$login])) {
                $data['utilizadores'][] = ['id' => 'json-user:'.hash('sha256', $login), 'utilizador' => $login, 'nome' => $login];
                $operatorLogins[$login] = true;
            }
        }
        foreach ($data['agend'] as $index => $appointment) {
            if (is_array($appointment)) {
                $data['agend'][$index] = $this->shortenLongCodes($appointment);
            }
        }
        if (isset($data['config']['precoAno']) && is_scalar($data['config']['precoAno'])) {
            $data['config']['precoAno'] = (string) $data['config']['precoAno'];
        }
        Validator::make($data, [
            'config' => ['sometimes', 'array'],
            ...collect(ApplicationDataService::CONFIG_RULES)->mapWithKeys(fn (array $rules, string $key): array => ['config.'.$key => $rules])->all(),
            'agend.*.id' => ['required', 'distinct'],
            'agend.*.grupo' => ['sometimes', 'nullable', 'string', 'max:80'],
            'agend.*.sid' => ['sometimes', 'nullable', 'string', 'max:80'],
            'agend.*.utilizador' => ['sometimes', 'nullable', 'string', 'max:100'],
            'agend.*.historico' => ['sometimes', 'nullable', 'string', 'max:60000'],
            'agend.*.excecao' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'feriados.*.id' => ['required', 'distinct'],
            'utilizadores.*.id' => ['required', 'distinct'],
            'impressoes.*.id' => ['required', 'distinct'],
            'alertas.*.id' => ['required', 'distinct'],
            'agend.*.data' => ['required', 'date_format:Y-m-d'],
            'agend.*.codigo' => ['required', 'string', 'max:80'],
            'agend.*.nome' => ['sometimes', 'nullable', 'string', 'max:255'],
            'agend.*.nif' => ['sometimes', 'nullable', 'string', 'max:32'],
            'agend.*.telefone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'agend.*.email' => ['sometimes', 'nullable', 'string', 'max:255'],
            'agend.*.freguesia' => ['sometimes', 'nullable', 'string', 'max:120'],
            'agend.*.servico' => ['sometimes', 'nullable', 'string', 'max:100'],
            'feriados.*.data' => ['required', 'date_format:Y-m-d', 'distinct'],
            'feriados.*.desc' => ['sometimes', 'string', 'max:255'],
            'utilizadores.*.utilizador' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'utilizadores.*.nome' => ['sometimes', 'nullable', 'string', 'max:255'],
            'utilizadores.*.email' => ['sometimes', 'nullable', 'string', 'max:255'],
            'impressoes.*.ficheiro' => ['sometimes', 'nullable', 'string', 'max:255'],
            'impressoes.*.onde' => ['sometimes', 'nullable', 'string', 'max:255'],
            'impressoes.*.por' => ['sometimes', 'nullable', 'string', 'max:100'],
            'alertas.*.autor' => ['sometimes', 'nullable', 'string', 'max:100'],
            'alertas.*.autorNome' => ['sometimes', 'nullable', 'string', 'max:255'],
            'alertas.*.inicio' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'alertas.*.fim' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'alertas.*.texto' => ['sometimes', 'string', 'max:10000'],
        ])->validate();

        return $data;
    }

    /**
     * The Funchal Alerta code is optional: backups made after the change carry it in «codigoFA»;
     * older files and Access carry it in «codigo», which may also hold the request number.
     */
    private function funchalAlertCode(array $row): ?string
    {
        $code = array_key_exists('codigoFA', $row) ? trim((string) $row['codigoFA']) : trim((string) ($row['codigo'] ?? ''));

        return $code === '' || $code === 'Pedido' || preg_match('/^\d{4}\/\d{4,}$/', $code) ? null : $code;
    }

    /**
     * Some Access rows have free text (notes, several codes) in the code field, which only holds 80 characters.
     * The first Funchal Alerta code found is kept as the code and the full original text moves to the notes,
     * so nothing is lost and the import does not fail.
     */
    private function shortenLongCodes(array $row): array
    {
        foreach (['codigo', 'codigoFA'] as $field) {
            $value = trim((string) ($row[$field] ?? ''));
            if (mb_strlen($value) <= 80) {
                continue;
            }
            $row[$field] = preg_match('/FNC\s*-?\s*\d+(?:\s*-\s*\d{2,4})?/iu', $value, $match)
                ? mb_strtoupper((string) preg_replace('/\s+/u', '', $match[0]))
                : ($field === 'codigo' ? 'Pedido' : '');
            $notes = trim((string) ($row['obs'] ?? ''));
            if (! str_contains($notes, $value)) {
                $row['obs'] = trim($notes."\n".'Código no Access: '.$value);
            }
        }

        return $row;
    }

    /**
     * Keeps the request number from a backup when it is valid and not used by another request.
     */
    private function freeRequestNumber(mixed $number): ?string
    {
        $number = trim((string) $number);

        return preg_match('/^\d{4}\/\d{4,}$/', $number) && ! DB::table('service_requests')->where('request_number', $number)->exists() ? $number : null;
    }

    private function isNonRequest(array $row): bool
    {
        return Appointment::typeForCode(trim((string) ($row['codigo'] ?? ''))) !== 'collection';
    }

    private function appointmentState(array $row): array
    {
        $code = trim((string) ($row['codigo'] ?? ''));
        $service = trim((string) ($row['servico'] ?? ''));
        $createdAt = $this->timestamp($row['dataRegisto'] ?? null);
        $now = CarbonImmutable::now();

        if ($code === 'A agendar') {
            $expires = $this->millisecondDate($row['ate'] ?? null) ?? $this->millisecondDate($row['_t0'] ?? null)?->addMinutes(6)
                ?? $this->millisecondDate($row['_m'] ?? null)?->addMinutes(6);

            return ['type' => 'hold', 'appointment_status' => $expires && $expires->gt($now) ? 'held' : 'expired', 'request_status' => 'received', 'hold_expires_at' => $expires];
        }
        if ($code === 'Reserva') {
            $expires = $this->millisecondDate($row['ate'] ?? null) ?? $createdAt?->addHour();

            return ['type' => 'reservation', 'appointment_status' => $expires && $expires->gt($now) ? 'reserved' : 'expired', 'request_status' => 'received', 'hold_expires_at' => $expires];
        }
        if (mb_strtolower($code) === 'tolerância' || str_starts_with($code, 'FNC-TOLERÂNCIA-')) {
            return ['type' => 'tolerance', 'appointment_status' => 'confirmed', 'request_status' => 'received', 'hold_expires_at' => null];
        }
        if (str_starts_with($code, 'FNC-FERIADO-') || str_starts_with($code, 'FNC-_-')) {
            return ['type' => 'blocked', 'appointment_status' => 'confirmed', 'request_status' => 'received', 'hold_expires_at' => null];
        }
        if (preg_match('/^cancelad|^outro$/iu', $service)) {
            return ['type' => 'collection', 'appointment_status' => 'cancelled', 'request_status' => 'cancelled', 'hold_expires_at' => null];
        }
        if ($service === 'Sim') {
            return ['type' => 'collection', 'appointment_status' => 'completed', 'request_status' => 'completed', 'hold_expires_at' => null];
        }
        if ($service === 'Não') {
            return ['type' => 'collection', 'appointment_status' => 'not_completed', 'request_status' => 'not_completed', 'hold_expires_at' => null];
        }

        return ['type' => 'collection', 'appointment_status' => 'confirmed', 'request_status' => 'received', 'hold_expires_at' => null];
    }

    private function slotRange(mixed $value): ?array
    {
        if (! is_string($value) || ! preg_match('/^(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})$/', trim($value), $match)) {
            return null;
        }
        foreach (self::HOURS as [$start, $end]) {
            if ($match[1] === $start && $match[2] === $end) {
                return [$match[1], $match[2]];
            }
        }
        if (! preg_match('/^(0[8-9]|1[0-3]):00$/', $match[1]) || ! preg_match('/^(0[9]|1[0-4]):00$/', $match[2])) {
            return null;
        }
        if (CarbonImmutable::createFromFormat('H:i', $match[1])->addHour()->format('H:i') > $match[2]) {
            return null;
        }

        return [$match[1], $match[2]];
    }

    private function safeSettings(array $config): array
    {
        return array_intersect_key($config, array_flip(ApplicationDataService::CONFIG_KEYS));
    }

    private function validDate(mixed $value): bool
    {
        return is_string($value) && (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
            && CarbonImmutable::hasFormat($value, 'Y-m-d');
    }

    private function timestamp(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        try {
            return CarbonImmutable::parse($value, config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }

    private function millisecondDate(mixed $value): ?CarbonImmutable
    {
        if (! is_numeric($value) || (float) $value <= 0) {
            return null;
        }

        return CarbonImmutable::createFromTimestampMs((int) $value, config('app.timezone'));
    }

    private function createdAt(mixed $value): CarbonImmutable
    {
        return $this->millisecondDate($value) ?? $this->timestamp($value) ?? CarbonImmutable::now(config('app.timezone'));
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }
        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }
}
