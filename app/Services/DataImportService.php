<?php

namespace App\Services;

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
                $unmappedTimes[] = (int) $row['id'];
            }
        }

        return [
            'counts' => $counts,
            'unmapped_time_row_ids' => $unmappedTimes,
            'invalid_agenda_ids' => $idErrors,
            'will_import_settings' => count($this->safeSettings($data['config'] ?? [])) + (trim((string) ($data['notas'] ?? '')) !== '' ? 1 : 0),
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
            $counts = [
                'operators' => 0, 'service_requests' => 0, 'appointments' => 0,
                'appointment_slots' => 0, 'holidays' => 0, 'print_logs' => 0,
                'request_events' => 0, 'settings' => 0, 'announcements' => 0, 'maintained' => 0,
            ];

            foreach ($data['utilizadores'] as $operator) {
                if (! is_array($operator) || ! is_scalar($operator['id'] ?? null)) {
                    continue;
                }
                $existingOperator = DB::table('operators')->where('record_key', (string) $operator['id'])->first() ?? DB::table('operators')->where('legacy_key', 'utilizadores:'.$operator['id'])->first();
                if ($preserveEdits && $existingOperator && $existingOperator->import_version !== null && $existingOperator->row_version > $existingOperator->import_version) {
                    $counts['maintained']++;

                    continue;
                }
                DB::table('operators')->updateOrInsert(
                    $existingOperator ? ['id' => $existingOperator->id] : ['record_key' => (string) $operator['id']],
                    [
                        'legacy_key' => 'utilizadores:'.$operator['id'],
                        'record_key' => (string) $operator['id'],
                        'row_version' => ($existingOperator?->row_version ?? 0) + 1, 'import_version' => ($existingOperator?->row_version ?? 0) + 1,
                        'username' => (string) ($operator['utilizador'] ?? 'legacy-'.$operator['id']),
                        'name' => $this->nullableString($operator['nome'] ?? null),
                        'email' => $this->nullableString($operator['email'] ?? null),
                        'updated_at' => now(), 'created_at' => $this->createdAt($operator['_c'] ?? null),
                    ],
                );
                $counts['operators']++;
            }

            $operatorIds = DB::table('operators')->pluck('id', 'username')->all();
            $slotIds = DB::table('schedule_slots')->get(['id', 'service_date', 'starts_at'])
                ->mapWithKeys(fn ($slot) => [$slot->service_date.'|'.substr($slot->starts_at, 0, 5) => $slot->id])->all();
            $now = now();

            foreach ($data['feriados'] as $holiday) {
                if (! is_array($holiday) || ! is_scalar($holiday['id'] ?? null) || ! $this->validDate($holiday['data'] ?? null)) {
                    continue;
                }
                $existingHoliday = DB::table('holidays')->where('record_key', (string) $holiday['id'])->first() ?? DB::table('holidays')->where('holiday_date', $holiday['data'])->first();
                if ($preserveEdits && $existingHoliday && $existingHoliday->import_version !== null && $existingHoliday->row_version > $existingHoliday->import_version) {
                    $counts['maintained']++;

                    continue;
                }
                DB::table('holidays')->updateOrInsert(
                    $existingHoliday ? ['id' => $existingHoliday->id] : ['record_key' => (string) $holiday['id']],
                    [
                        'legacy_key' => 'feriados:'.$holiday['id'],
                        'record_key' => (string) $holiday['id'],
                        'row_version' => ($existingHoliday?->row_version ?? 0) + 1, 'import_version' => ($existingHoliday?->row_version ?? 0) + 1,
                        'holiday_date' => substr($holiday['data'], 0, 10),
                        'description' => (string) ($holiday['desc'] ?? 'Feriado'),
                        'created_at' => $this->createdAt($holiday['_c'] ?? null), 'updated_at' => $now,
                    ],
                );
                $counts['holidays']++;
            }

            $groupRequests = [];
            foreach ($data['agend'] as $row) {
                $legacyId = is_numeric($row['id']) ? (int) $row['id'] : null;
                $sourceKey = 'agend:'.$row['id'];
                $date = substr((string) $row['data'], 0, 10);
                $code = trim((string) ($row['codigo'] ?? ''));
                $service = trim((string) ($row['servico'] ?? ''));
                $range = $this->slotRange($row['horario']);
                $classification = $this->appointmentState($row);
                $requestId = null;
                $existingAppointment = DB::table('appointments')->where('record_key', (string) $row['id'])->first() ?? DB::table('appointments')->where('legacy_key', $sourceKey)->first();

                if ($preserveEdits && $existingAppointment && $existingAppointment->import_version !== null && $existingAppointment->row_version > $existingAppointment->import_version) {
                    $counts['maintained']++;

                    continue;
                }
                if (! $this->isNonRequest($row)) {
                    $group = trim((string) ($row['grupo'] ?? ''));
                    $sharedRequestId = $existingAppointment?->service_request_id ?? ($group !== '' ? ($groupRequests[$group] ?? null) : null);
                    $requestKey = $sharedRequestId ? ['id' => $sharedRequestId] : ['legacy_key' => $sourceKey];
                    $requestVersion = (int) DB::table('service_requests')->where($requestKey)->value('row_version');
                    DB::table('service_requests')->updateOrInsert(
                        $requestKey,
                        [
                            'legacy_id' => $legacyId,
                            'request_code' => $code,
                            'row_version' => $requestVersion + 1,
                            'status' => $classification['request_status'],
                            'applicant_name' => $this->nullableString($row['nome'] ?? null) ?? '[Sem nome no registo legado]',
                            'nif' => $this->nullableString($row['nif'] ?? null),
                            'phone' => $this->nullableString($row['telefone'] ?? null),
                            'email' => $this->nullableString($row['email'] ?? null),
                            'address' => $this->nullableString($row['morada'] ?? null),
                            'parish' => $this->nullableString($row['freguesia'] ?? null),
                            'requested_items' => $this->nullableString($row['objetos'] ?? null),
                            'service_type' => 'Remoção a pedido',
                            'reason' => $this->nullableString($row['motivo'] ?? null),
                            'notes' => $this->nullableString($row['obs'] ?? null),
                            'submitted_at' => $this->timestamp($row['dataRegisto'] ?? null),
                            'created_at' => $this->createdAt($row['_c'] ?? null), 'updated_at' => $now,
                        ],
                    );
                    $requestId = DB::table('service_requests')->where($requestKey)->value('id');
                    if ($group !== '') {
                        $groupRequests[$group] = $requestId;
                    }
                    $counts['service_requests']++;
                }

                $appointmentKey = $sourceKey;
                $holdExpiresAt = $classification['hold_expires_at'];
                DB::table('appointments')->updateOrInsert(
                    $existingAppointment ? ['id' => $existingAppointment->id] : ['record_key' => (string) $row['id']],
                    [
                        'legacy_id' => $legacyId,
                        'record_key' => (string) ($row['id']),
                        'row_version' => ($existingAppointment?->row_version ?? 0) + 1,
                        'import_version' => ($existingAppointment?->row_version ?? 0) + 1,
                        'service_date' => $date,
                        'starts_at' => $range[0].':00',
                        'ends_at' => $range[1].':00',
                        'reference_code' => $code,
                        'outcome' => $service,
                        'outcome_reason' => $row['motivo'] ?? '',
                        'operator_login' => $row['utilizador'] ?? '',
                        'registered_at' => $this->timestamp($row['dataRegisto'] ?? null),
                        'history_text' => $row['historico'] ?? '',
                        'group_key' => $row['grupo'] ?? null,
                        'session_key' => $row['sid'] ?? null,
                        'is_bank' => (bool) ($row['bdp'] ?? false),
                        'exception_reason' => $row['excecao'] ?? null,
                        'source_reference' => ! empty($row['_acc']) ? (string) $row['id'] : null,
                        'source_imported_at' => $now,
                        'created_by_user_id' => DB::table('users')->where('username', $row['utilizador'] ?? '')->value('id'),
                        'deleted_at' => null,
                        'service_request_id' => $requestId,
                        'type' => $classification['type'],
                        'status' => $classification['appointment_status'],
                        'group_uuid' => null,
                        'hold_expires_at' => $holdExpiresAt,
                        'updated_at' => $now,
                        'created_at' => $this->createdAt($row['_c'] ?? null),
                    ],
                );
                $appointmentId = DB::table('appointments')->where('record_key', (string) $row['id'])->value('id');
                $counts['appointments']++;
                DB::table('appointment_slots')->where('appointment_id', $appointmentId)->delete();

                foreach ($this->slotTimes($range) as [$start, $end]) {
                    $slotKey = $date.'|'.$start;
                    if (! isset($slotIds[$slotKey])) {
                        DB::table('schedule_slots')->insertOrIgnore([
                            'service_date' => $date, 'starts_at' => $start.':00', 'ends_at' => $end.':00',
                            'created_at' => $now, 'updated_at' => $now,
                        ]);
                        $slotIds[$slotKey] = DB::table('schedule_slots')->where('service_date', $date)
                            ->where('starts_at', $start.':00')->value('id');
                    }
                    DB::table('appointment_slots')->insertOrIgnore([
                        'appointment_id' => $appointmentId, 'schedule_slot_id' => $slotIds[$slotKey],
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $counts['appointment_slots']++;
                }

                $eventKey = 'agend-history:'.$row['id'];
                DB::table('request_events')->updateOrInsert(
                    ['legacy_key' => $eventKey],
                    [
                        'legacy_id' => $legacyId,
                        'service_request_id' => $requestId,
                        'appointment_id' => $appointmentId,
                        'actor_user_id' => null,
                        'operator_id' => $operatorIds[(string) ($row['utilizador'] ?? '')] ?? null,
                        'event_type' => 'legacy_import',
                        'event_at' => $this->timestamp($row['dataRegisto'] ?? null) ?? CarbonImmutable::parse($date),
                        'payload' => json_encode([
                            'history' => $row['historico'] ?? null,
                            'legacy_status_value' => $service,
                            'legacy_reason' => $row['motivo'] ?? null,
                            'operator_login' => $row['utilizador'] ?? null,
                        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                        'updated_at' => $now, 'created_at' => $this->createdAt($row['_c'] ?? null),
                    ],
                );
                $counts['request_events']++;
            }

            foreach ($data['impressoes'] as $print) {
                if (! is_array($print) || ! is_scalar($print['id'] ?? null)) {
                    continue;
                }
                $existingPrint = DB::table('print_logs')->where('record_key', (string) $print['id'])->first() ?? (is_numeric($print['id']) ? DB::table('print_logs')->where('legacy_id', (int) $print['id'])->first() : null);
                DB::table('print_logs')->updateOrInsert(
                    $existingPrint ? ['id' => $existingPrint->id] : ['record_key' => (string) $print['id']],
                    [
                        'record_key' => (string) $print['id'],
                        'row_version' => ($existingPrint?->row_version ?? 0) + 1,
                        'printed_date' => $this->validDate($print['data'] ?? null) ? substr($print['data'], 0, 10) : null,
                        'printed_at' => $this->timestamp($print['em'] ?? null),
                        'file_name' => $this->nullableString($print['ficheiro'] ?? null),
                        'location' => $print['onde'] ?? null,
                        'operator_name' => $this->nullableString($print['por'] ?? null),
                        'operator_id' => $operatorIds[(string) ($print['por'] ?? '')] ?? null,
                        'user_id' => null,
                        'created_at' => $this->createdAt($print['_c'] ?? null), 'updated_at' => $now,
                    ],
                );
                $counts['print_logs']++;
            }

            $settings = $this->safeSettings($data['config'] ?? []);
            if (trim((string) ($data['notas'] ?? '')) !== '') {
                $settings['notas'] = (string) $data['notas'];
            }
            foreach ($settings as $key => $value) {
                $existing = DB::table('application_settings')->where('key', $key)->first();
                if ($preserveEdits && $existing && $existing->import_version !== null && $existing->row_version > $existing->import_version) {
                    $counts['maintained']++;

                    continue;
                }
                $version = ($existing?->row_version ?? 0) + 1;
                DB::table('application_settings')->updateOrInsert(
                    ['key' => $key],
                    ['value' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'row_version' => $version, 'import_version' => $version, 'updated_at' => $now, 'created_at' => $existing?->created_at ?? $now],
                );
                $counts['settings']++;
            }

            foreach ($data['alertas'] as $alert) {
                if (! is_array($alert) || empty($alert['id']) || trim((string) ($alert['texto'] ?? $alert['mensagem'] ?? $alert['message'] ?? '')) === '') {
                    continue;
                }
                DB::table('announcements')->updateOrInsert(
                    ['record_key' => (string) $alert['id']],
                    [
                        'message' => (string) ($alert['texto'] ?? $alert['mensagem'] ?? $alert['message']),
                        'starts_on' => ($alert['inicio'] ?? '') ?: null,
                        'ends_on' => ($alert['fim'] ?? '') ?: null,
                        'important' => (bool) ($alert['importante'] ?? false),
                        'author_login' => $alert['autor'] ?? null,
                        'author_name' => $alert['autorNome'] ?? null,
                        'created_by_user_id' => null,
                        'created_at' => $this->timestamp($alert['criado'] ?? null) ?? now(),
                        'updated_at' => $now,
                    ],
                );
                $counts['announcements']++;
            }

            DB::table('application_changes')->insert(['resource' => 'import', 'created_at' => now()]);

            return ['imported' => $counts, 'preview' => $preview];
        }, attempts: 3);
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
        if (isset($data['config']['precoAno']) && is_scalar($data['config']['precoAno'])) {
            $data['config']['precoAno'] = (string) $data['config']['precoAno'];
        }
        Validator::make($data, [
            'config' => ['sometimes', 'array'],
            ...collect(ApplicationDataService::CONFIG_RULES)->mapWithKeys(fn (array $rules, string $key): array => ['config.'.$key => $rules])->all(),
            'agend.*.id' => ['required', 'distinct'],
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
            'utilizadores.*.utilizador' => ['required', 'string', 'max:255'],
            'alertas.*.texto' => ['sometimes', 'string', 'max:10000'],
        ])->validate();

        return $data;
    }

    private function isNonRequest(array $row): bool
    {
        $code = trim((string) ($row['codigo'] ?? ''));

        return in_array($code, ['A agendar', 'Reserva', 'TOLERÂNCIA'], true)
            || str_starts_with($code, 'FNC-TOLERÂNCIA-')
            || str_starts_with($code, 'FNC-FERIADO-')
            || str_starts_with($code, 'FNC-_-');
    }

    private function appointmentState(array $row): array
    {
        $code = trim((string) ($row['codigo'] ?? ''));
        $service = trim((string) ($row['servico'] ?? ''));
        $createdAt = $this->timestamp($row['dataRegisto'] ?? null);
        $now = CarbonImmutable::now();

        if ($code === 'A agendar') {
            $expires = $this->millisecondDate($row['_t0'] ?? null)?->addMinutes(6)
                ?? $this->millisecondDate($row['_m'] ?? null)?->addMinutes(6);

            return ['type' => 'hold', 'appointment_status' => $expires && $expires->gt($now) ? 'held' : 'expired', 'request_status' => 'received', 'hold_expires_at' => $expires];
        }
        if ($code === 'Reserva') {
            $expires = $createdAt?->addHour();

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

    private function slotTimes(array $range): array
    {
        [$start, $end] = $range;
        $slots = [];
        $cursor = CarbonImmutable::createFromFormat('H:i', $start);
        $finish = CarbonImmutable::createFromFormat('H:i', $end);
        while ($cursor->lt($finish)) {
            $next = $cursor->addHour();
            $slots[] = [$cursor->format('H:i'), $next->format('H:i')];
            $cursor = $next;
        }

        return $slots;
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
        return $this->timestamp($value) ?? CarbonImmutable::now(config('app.timezone'));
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
