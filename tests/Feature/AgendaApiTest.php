<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AgendaApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function staff(): User
    {
        return User::factory()->create(['username' => 'operator-'.Str::random(8)]);
    }

    private function administrator(): User
    {
        $user = $this->staff();
        $role = Role::query()->where('name', 'administrator')->firstOrFail();
        $user->roles()->attach($role);

        return $user;
    }

    private function hold(string $id, string $hour = '08:00 - 09:00', string $date = '2026-10-26'): array
    {
        return ['type' => 'create', 'id' => $id, 'data' => ['data' => $date, 'horario' => $hour, 'codigo' => 'A agendar']];
    }

    private function send(array $operations, string $session = 'workstation-a')
    {
        $operations = array_map(fn (array $operation): array => $operation + ['request_version' => 1], $operations);

        return $this->postJson('/api/agenda/transactions', ['request_id' => (string) Str::uuid(), 'session' => $session, 'operations' => $operations]);
    }

    private function fields(): array
    {
        return ['codigo' => 'FNC-12345-26', 'nome' => 'Applicant', 'nif' => '123456789', 'telefone' => '291000000', 'morada' => 'Test address', 'freguesia' => 'Sé', 'objetos' => 'Chair'];
    }

    public function test_protects_internal_data_and_removes_whole_state_writes(): void
    {
        $this->getJson('/api/app/bootstrap')->assertUnauthorized();
        $this->getJson('/api/agenda')->assertUnauthorized();
        $this->actingAs($this->staff())->putJson('/api/app/state', ['payload' => []])->assertNotFound();
    }

    public function test_bootstrap_excludes_history_and_agenda_queries_are_paginated(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('one'), $this->hold('two', '09:00 - 10:00')])->assertOk();

        $this->getJson('/api/app/bootstrap')->assertOk()->assertJsonMissingPath('agend')->assertJsonMissingPath('payload')->assertJsonMissingPath('reservations.0.historico');
        $this->getJson('/api/agenda?from=2026-10-26&to=2026-10-26&per_page=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 2)->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/agenda?calendar=1')->assertOk()->assertJsonMissingPath('data.0.historico');
    }

    public function test_rejects_entire_group_if_any_slot_is_already_booked(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('occupied', '10:00 - 11:00')])->assertOk();

        $this->send([$this->hold('new-one'), $this->hold('new-two', '10:00 - 11:00')])->assertConflict();

        $this->assertDatabaseMissing('appointments', ['public_id' => 'new-one']);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_partial_edits_leave_unloaded_records_untouched_and_reject_stale_versions(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('one'), $this->hold('two', '09:00 - 10:00')])->assertOk();
        $this->send([['type' => 'update', 'id' => 'one', 'version' => 1, 'data' => $this->fields()]])->assertOk()->assertJsonPath('data.0._version', 2);

        $this->send([['type' => 'update', 'id' => 'one', 'version' => 1, 'data' => ['nome' => 'Stale edit']]])->assertConflict();

        $this->assertDatabaseHas('appointments', ['public_id' => 'two', 'row_version' => 1, 'deleted_at' => null]);
        $this->assertDatabaseHas('service_requests', ['applicant_name' => 'Applicant']);
        $this->assertDatabaseMissing('service_requests', ['applicant_name' => 'Stale edit']);
    }

    public function test_expired_holds_disappear_and_cannot_be_confirmed(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('expired')])->assertOk();
        $this->travel(7)->minutes();

        $this->getJson('/api/agenda')->assertJsonPath('meta.total', 0);
        $this->send([['type' => 'update', 'id' => 'expired', 'version' => 1, 'data' => $this->fields()]])->assertConflict();
        $this->send([$this->hold('replacement')])->assertOk();
    }

    public function test_another_user_cannot_confirm_someone_elses_hold(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('owned')])->assertOk();
        $this->actingAs($this->staff());

        $this->send([['type' => 'update', 'id' => 'owned', 'version' => 1, 'data' => $this->fields()]])->assertConflict();
        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_rejects_closed_dates_and_requires_sixth_slot_acknowledgement(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('weekend', '08:00 - 09:00', '2026-10-25')])->assertUnprocessable();
        $hours = ['08:00 - 09:00', '09:00 - 10:00', '10:00 - 11:00', '11:00 - 12:00', '12:00 - 13:00'];
        $this->send(array_map(fn ($hour, $i) => $this->hold('slot-'.$i, $hour), $hours, array_keys($hours)))->assertOk();

        $this->send([$this->hold('sixth', '13:00 - 14:00')])->assertUnprocessable()->assertJsonValidationErrors('excecao');
        $exception = $this->hold('sixth', '13:00 - 14:00');
        $exception['data']['excecao'] = 'sim';
        $this->send([$exception])->assertOk();
    }

    public function test_bank_group_is_booked_and_rescheduled_atomically(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $hours = ['08:00 - 09:00', '09:00 - 10:00', '10:00 - 11:00', '11:00 - 12:00'];
        $this->send(array_map(fn ($hour, $i) => $this->hold('bank-'.$i, $hour), $hours, array_keys($hours)))->assertOk();
        $operations = array_map(fn ($i) => ['type' => 'update', 'id' => 'bank-'.$i, 'version' => 1, 'data' => array_merge($this->fields(), ['nif' => '500792771', 'grupo' => 'bank-group'])], range(0, 3));
        $this->send($operations)->assertOk();
        $moves = array_map(fn ($i) => ['type' => 'update', 'id' => 'bank-'.$i, 'version' => 2, 'data' => ['data' => '2026-10-27']], range(0, 3));

        $this->send($moves)->assertOk()->assertJsonCount(4, 'data');
        $this->getJson('/api/agenda/bank-0')->assertJsonCount(4, 'group');
        $this->assertDatabaseCount('service_requests', 1);
        $this->assertSame(0, DB::table('appointments')->where('service_date', '2026-10-26')->count());
        $this->assertSame(4, DB::table('appointments')->where('service_date', '2026-10-27')->count());
    }

    public function test_cancellation_releases_slot_and_future_validation_is_rejected(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('cancel')])->assertOk();
        $this->send([['type' => 'update', 'id' => 'cancel', 'version' => 1, 'data' => $this->fields()]])->assertOk();
        $this->send([['type' => 'update', 'id' => 'cancel', 'version' => 2, 'data' => ['servico' => 'Sim']]])->assertUnprocessable();
        $this->send([['type' => 'update', 'id' => 'cancel', 'version' => 2, 'data' => ['servico' => 'Cancelado pelo Munícipe', 'motivo' => 'No longer needed']]])->assertOk();

        $this->send([$this->hold('free-again')])->assertOk();
        $this->assertDatabaseHas('appointments', ['public_id' => 'cancel', 'status' => 'cancelled']);
        $this->assertDatabaseHas('appointment_events', ['event_type' => 'validated']);
    }

    public function test_admin_settings_and_holidays_reject_unprivileged_changes_and_secret_keys(): void
    {
        $this->actingAs($this->staff());
        $this->patchJson('/api/app/settings', ['changes' => ['limiteDia' => 4], 'versions' => []])->assertForbidden();
        $this->postJson('/api/app/resources/feriados', ['operations' => [['type' => 'create', 'id' => 'holiday', 'data' => ['data' => '2026-12-25', 'desc' => 'Holiday']]]])->assertForbidden();
        $this->actingAs($this->administrator());
        $this->patchJson('/api/app/settings', ['changes' => ['apiToken' => 'should-never-be-saved'], 'versions' => []])->assertUnprocessable();
        $this->assertDatabaseMissing('application_settings', ['key' => 'apiToken']);
    }

    public function test_the_reception_channel_is_stored_with_the_request_and_its_options_are_set_by_administrators(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('channel')])->assertOk();
        $this->send([['type' => 'update', 'id' => 'channel', 'version' => 1, 'data' => ['codigo' => 'Pedido', 'canal' => 'Telefone', 'conditions_informed' => true] + array_diff_key($this->fields(), ['codigo' => true])]])
            ->assertOk()->assertJsonPath('data.0.canal', 'Telefone')->assertJsonPath('data.0.codigoFA', '');
        $this->assertDatabaseHas('service_requests', ['applicant_name' => 'Applicant', 'reception_channel' => 'Telefone', 'request_code' => null]);
        $this->patchJson('/api/app/settings', ['changes' => ['canais' => ['Telefone', 'Funchal Alerta']], 'versions' => []])->assertForbidden();

        $this->actingAs($this->administrator());
        $this->patchJson('/api/app/settings', ['changes' => ['canais' => ['Telefone', 'Telefone']], 'versions' => []])->assertUnprocessable();
        $this->patchJson('/api/app/settings', ['changes' => ['canais' => ['Telefone', 'Presencial', 'Funchal Alerta']], 'versions' => []])
            ->assertOk()->assertJsonPath('config.canais', ['Telefone', 'Presencial', 'Funchal Alerta']);
    }

    public function test_configuration_versions_prevent_silent_overwrites(): void
    {
        $this->actingAs($this->administrator());
        $this->patchJson('/api/app/settings', ['changes' => ['limiteDia' => 4], 'versions' => []])->assertOk();

        $this->patchJson('/api/app/settings', ['changes' => ['limiteDia' => 6], 'versions' => []])->assertConflict();

        $this->assertDatabaseHas('application_settings', ['key' => 'limiteDia', 'value' => '4']);
    }

    public function test_public_and_internal_bookings_share_the_same_availability(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $fields = ['applicant_name' => 'Public applicant', 'nif' => '123456789', 'phone' => '291000000', 'address' => 'Test address', 'parish' => 'Sé', 'requested_items' => 'Chair', 'request_code' => 'FNC-124-26', 'service_date' => '2026-10-26', 'starts_at' => '08:00'];
        $this->postJson('/api/public/requests', $fields)->assertCreated();
        $this->postJson('/api/public/requests', $fields)->assertConflict();
        $this->actingAs($this->staff());

        $this->send([$this->hold('conflict')])->assertConflict();
        $this->getJson('/api/agenda?from=2026-10-26&to=2026-10-26')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.nome', 'Public applicant');
    }

    public function test_search_and_statistics_include_unloaded_historical_records(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('historical')])->assertOk();
        $this->send([['type' => 'update', 'id' => 'historical', 'version' => 1, 'data' => $this->fields()]])->assertOk();
        $this->travelTo('2027-01-01 10:00:00');

        $this->getJson('/api/agenda?q=123456789&list=1')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/app/statistics?year=2026')->assertOk()->assertJsonPath('kpis.0.1', 1)->assertJsonMissingPath('rows');
        $this->getJson('/api/app/bootstrap')->assertJsonPath('pending_count', 1);
    }

    public function test_service_sheet_is_private_and_can_be_reopened_by_another_operator(): void
    {
        Storage::fake('local');
        $this->actingAs($this->staff());
        $response = $this->postJson('/api/documents', ['owner' => 'folha:2026-10-26', 'file' => UploadedFile::fake()->createWithContent('26-10-2026.pdf', "%PDF-1.4\nExample")])->assertCreated();
        $id = $response->json('id');
        $this->actingAs($this->staff());

        $this->getJson('/api/documents?owner=folha:2026-10-26')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->get('/api/documents/'.$id)->assertOk()->assertDownload('26-10-2026.pdf');
        $this->deleteJson('/api/documents/'.$id)->assertForbidden();
    }

    public function test_reservations_keep_their_expiry_and_can_be_resumed_by_the_owner(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('reservation')])->assertOk();
        $reserved = $this->send([['type' => 'update', 'id' => 'reservation', 'version' => 1, 'data' => ['codigo' => 'Reserva', 'reservaNome' => 'Maria Silva', 'reservaContacto' => '912 345 678']]])->assertOk()->json('data.0');
        $this->travel(30)->minutes();
        $updated = $this->send([['type' => 'update', 'id' => 'reservation', 'version' => 2, 'data' => []]])->assertOk()->json('data.0');
        $this->assertSame($reserved['ate'], $updated['ate']);

        $this->send([['type' => 'update', 'id' => 'reservation', 'version' => 3, 'data' => ['codigo' => 'A agendar']]], 'owner-new-tab')->assertOk()->assertJsonPath('data.0.sid', 'owner-new-tab');
    }

    public function test_a_reservation_needs_a_name_and_contact_and_lasts_until_ten_pm_of_the_day_it_is_made(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('reservation')])->assertOk();
        $this->send([['type' => 'update', 'id' => 'reservation', 'version' => 1, 'data' => ['codigo' => 'Reserva']]])->assertUnprocessable()->assertJsonValidationErrors('reservaNome');
        $reserved = $this->send([['type' => 'update', 'id' => 'reservation', 'version' => 1, 'data' => ['codigo' => 'Reserva', 'reservaNome' => 'Maria Silva', 'reservaContacto' => '912 345 678']]])
            ->assertOk()->assertJsonPath('data.0.reservaNome', 'Maria Silva')->assertJsonPath('data.0.reservaContacto', '912 345 678')->json('data.0');
        $this->assertSame(now()->setTime(22, 0)->getTimestampMs(), $reserved['ate']);
        $this->assertSame('', $this->getJson('/api/agenda/reservation')->assertOk()->json('data.motivo'));

        $this->actingAs($this->staff());
        $this->send([['type' => 'update', 'id' => 'reservation', 'version' => 2, 'data' => ['codigo' => 'A agendar']]], 'colleague')->assertOk();
        $this->assertDatabaseHas('appointments', ['public_id' => 'reservation', 'type' => 'hold', 'resolution_reason' => '']);

        $this->travelTo('2026-10-22 22:05:00');
        $this->send([$this->hold('late')])->assertOk();
        $this->send([['type' => 'update', 'id' => 'late', 'version' => 1, 'data' => ['codigo' => 'Reserva', 'reservaNome' => 'João', 'reservaContacto' => '291 000 000']]])->assertUnprocessable()->assertJsonValidationErrors('codigo');
    }

    public function test_tolerance_can_close_all_six_slots_and_blocks_public_availability(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $operations = [];
        for ($hour = 8; $hour < 14; $hour++) {
            $operation = $this->hold('tolerance-'.$hour, sprintf('%02d:00 - %02d:00', $hour, $hour + 1));
            $operation['data']['codigo'] = 'TOLERÂNCIA';
            $operations[] = $operation;
        }
        $this->send($operations)->assertOk()->assertJsonCount(6, 'data');

        $this->getJson('/api/public/availability?month=2026-10')->assertOk()->assertJsonMissing(['date' => '2026-10-26']);
        $this->send([$this->hold('blocked')])->assertConflict();

        /* a Lista da Agenda não mostra as tolerâncias de ponto (nem nas contagens por estado) */
        $this->getJson('/api/agenda?list=1')->assertOk()->assertJsonPath('meta.total', 0)->assertJsonMissingPath('meta.states.Tolerância');
        $this->getJson('/api/agenda?from=2026-10-26&to=2026-10-26')->assertOk()->assertJsonPath('meta.total', 6);
    }

    public function test_validation_requires_a_reason_for_failed_service_and_can_be_cleared(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('validation')])->assertOk();
        $this->send([['type' => 'update', 'id' => 'validation', 'version' => 1, 'data' => $this->fields()]])->assertOk();
        $this->travelTo('2026-10-26 10:00:00');
        $this->send([['type' => 'update', 'id' => 'validation', 'version' => 2, 'data' => ['servico' => 'Não']]])->assertUnprocessable()->assertJsonValidationErrors('motivo');
        $this->send([['type' => 'update', 'id' => 'validation', 'version' => 2, 'data' => ['servico' => 'Não', 'motivo' => 'Applicant absent']]])->assertOk();

        $this->send([['type' => 'update', 'id' => 'validation', 'version' => 3, 'data' => ['servico' => '', 'motivo' => '']]])->assertOk();

        $this->assertDatabaseHas('appointments', ['public_id' => 'validation', 'status' => 'confirmed']);
    }

    public function test_completed_service_keeps_the_work_order_number(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('ordem')])->assertOk();
        $this->send([['type' => 'update', 'id' => 'ordem', 'version' => 1, 'data' => $this->fields()]])->assertOk();
        $this->travelTo('2026-10-26 10:00:00');
        $this->send([['type' => 'update', 'id' => 'ordem', 'version' => 2, 'data' => ['servico' => 'Sim', 'ordemTrabalho' => ' OT-2026/123 ']]])->assertOk();

        $this->assertDatabaseHas('appointments', ['public_id' => 'ordem', 'status' => 'completed', 'work_order_number' => 'OT-2026/123']);
        $this->getJson('/api/agenda?from=2026-10-01&to=2026-10-31&calendar=1')->assertOk()->assertJsonFragment(['id' => 'ordem', 'ordemTrabalho' => 'OT-2026/123']);
        $this->send([['type' => 'update', 'id' => 'ordem', 'version' => 3, 'data' => ['ordemTrabalho' => str_repeat('9', 41)]]])->assertUnprocessable();
    }

    public function test_edit_lease_prevents_another_operator_overwriting_the_record(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $owner = $this->staff();
        $this->actingAs($owner);
        $this->send([$this->hold('locked')])->assertOk();
        $this->send([['type' => 'update', 'id' => 'locked', 'version' => 1, 'data' => $this->fields()]])->assertOk();
        $this->postJson('/api/agenda/locked/lock', ['session' => 'workstation-a'])->assertOk();
        $this->actingAs($this->staff());

        $this->send([['type' => 'update', 'id' => 'locked', 'version' => 2, 'data' => ['nome' => 'Other edit']]], 'workstation-b')->assertConflict();
        $this->postJson('/api/agenda/locked/lock', ['session' => 'workstation-b', 'release' => true])->assertConflict();
        $this->assertDatabaseMissing('service_requests', ['applicant_name' => 'Other edit']);
        $this->actingAs($owner)->postJson('/api/agenda/locked/lock', ['session' => 'workstation-a', 'release' => true])->assertOk();
    }

    public function test_partial_import_preserves_existing_data_and_respects_edits_since_the_previous_import(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->administrator());
        $source = ['id' => 123, 'data' => '2026-10-26', 'horario' => '08:00 - 09:00', ...$this->fields()];
        $body = ['resource' => 'agend', 'mode' => 'upsert', 'dados' => ['agend' => [$source]]];
        $this->postJson('/api/app/import', $body)->assertOk();
        $this->send([['type' => 'update', 'id' => '123', 'version' => 1, 'data' => ['nome' => 'Edited after import']]])->assertOk();

        $this->postJson('/api/app/import', $body)->assertOk()->assertJsonPath('result.imported.maintained', 1);

        $this->getJson('/api/agenda/123')->assertOk()->assertJsonPath('data.nome', 'Edited after import');
    }

    public function test_access_rows_with_long_text_in_the_code_field_are_imported_with_the_text_kept_in_the_notes(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->administrator());
        $long = 'FNC-2998643-26 munícipe voltou a ligar a pedir para acrescentar mais objetos ao pedido já registado';
        $rows = [
            ['id' => 501, 'data' => '2026-10-26', 'horario' => '08:00 - 09:00', ...$this->fields(), 'codigo' => $long, 'obs' => 'Prédio sem elevador'],
            ['id' => 502, 'data' => '2026-10-26', 'horario' => '09:00 - 10:00', ...$this->fields(), 'codigo' => str_repeat('Pedido feito ao balcão. ', 5)],
        ];

        $this->postJson('/api/app/import', ['resource' => 'agend', 'mode' => 'upsert', 'dados' => ['agend' => $rows]])->assertOk();

        $this->getJson('/api/agenda/501')->assertOk()->assertJsonPath('data.codigoFA', 'FNC-2998643-26')
            ->assertJsonPath('data.obs', "Prédio sem elevador\nCódigo no Access: ".$long);
        $this->getJson('/api/agenda/502')->assertOk()->assertJsonPath('data.codigoFA', '');
    }

    public function test_invalid_replacement_import_rolls_back_the_existing_records(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->administrator());
        $this->send([$this->hold('keep')])->assertOk();

        $this->postJson('/api/app/import', ['mode' => 'replace', 'dados' => ['agend' => [['id' => 9, 'data' => 'invalid', 'horario' => 'invalid', 'codigo' => '123']]]])->assertUnprocessable();

        $this->assertDatabaseHas('appointments', ['public_id' => 'keep', 'deleted_at' => null]);
    }

    public function test_metadata_backup_restores_uuid_resources_and_print_filenames(): void
    {
        $this->actingAs($this->administrator());
        $resourceData = [
            'feriados' => ['data' => '2026-12-25', 'desc' => 'Christmas'],
            'utilizadores' => ['utilizador' => 'directory-user', 'nome' => 'Directory user', 'email' => 'directory@example.test'],
            'impressoes' => ['data' => '2026-10-26', 'ficheiro' => '26-10-2026.pdf', 'onde' => 'server'],
            'alertas' => ['texto' => 'Team notice', 'inicio' => '2026-10-22', 'fim' => '2026-10-30', 'importante' => true],
        ];
        foreach ($resourceData as $resource => $data) {
            $this->postJson('/api/app/resources/'.$resource, ['operations' => [['type' => 'create', 'id' => $resource.'-test', 'data' => $data]]])->assertOk();
        }
        $document = $this->getJson('/api/app/export')->assertOk()->json('dados');

        $this->postJson('/api/app/import', ['dados' => $document, 'mode' => 'replace'])->assertOk();

        $this->getJson('/api/app/bootstrap')->assertOk()->assertJsonPath('feriados.0.desc', 'Christmas')->assertJsonPath('utilizadores.0.utilizador', 'directory-user')->assertJsonPath('impressoes.0.ficheiro', '26-10-2026.pdf')->assertJsonPath('alertas.0.texto', 'Team notice');
    }

    public function test_repeated_print_import_updates_one_record_without_duplicates(): void
    {
        $this->actingAs($this->administrator());
        $body = ['resource' => 'impressoes', 'mode' => 'upsert', 'dados' => ['impressoes' => [['id' => 'print-source', 'data' => '2026-10-26', 'em' => '2026-10-22 10:00:00', 'ficheiro' => 'old.pdf']]]];
        $this->postJson('/api/app/import', $body)->assertOk();
        $body['dados']['impressoes'][0]['ficheiro'] = 'current.pdf';
        $this->postJson('/api/app/import', $body)->assertOk();

        $this->assertDatabaseCount('print_logs', 1);
        $this->assertDatabaseHas('print_logs', ['public_id' => 'print-source', 'file_name' => 'current.pdf']);
    }

    public function test_retrying_a_transaction_does_not_duplicate_records_or_history(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $body = ['request_id' => (string) Str::uuid(), 'session' => 'workstation-a', 'operations' => [$this->hold('retry')]];
        $this->postJson('/api/agenda/transactions', $body)->assertOk();

        $this->postJson('/api/agenda/transactions', $body)->assertOk()->assertJsonPath('data.0._version', 1);

        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseCount('appointment_events', 1);
    }

    public function test_backup_restore_accepts_uuid_record_ids_and_preserves_fields(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->administrator());
        $id = (string) Str::uuid();
        $this->send([$this->hold($id)])->assertOk();
        $this->send([['type' => 'update', 'id' => $id, 'version' => 1, 'data' => $this->fields()]])->assertOk();
        $document = $this->getJson('/api/app/export')->assertOk()->json('dados');

        $this->postJson('/api/app/import', ['dados' => $document, 'mode' => 'replace'])->assertOk();

        $this->getJson('/api/agenda/'.$id)->assertOk()->assertJsonPath('data.nome', 'Applicant');
        $this->assertSame(1, DB::table('appointments')->whereNull('deleted_at')->count());
    }

    public function test_entities_proxy_keeps_credentials_on_server_and_returns_upstream_content(): void
    {
        config(['services.entities.url' => 'https://entities.example.test/search', 'services.entities.token' => 'test-server-secret', 'services.entities.client_id' => '', 'services.entities.client_secret' => '']);
        $payload = ['data' => [['id' => 42, 'name' => 'Test entity']], 'meta' => ['total' => 1]];
        Http::preventStrayRequests();
        Http::fake(['entities.example.test/*' => Http::response($payload)]);
        $this->postJson('/api/entities/search', ['nif' => '500792771'])->assertUnauthorized();
        $this->actingAs($this->staff())->postJson('/api/entities/search', ['nif' => '500792771'])->assertOk()->assertExactJson($payload);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-server-secret') && $request['filters'][0]['value'] === '500792771');
        $this->getJson('/api/app/bootstrap')->assertDontSee('test-server-secret');
    }

    public function test_entities_proxy_reports_upstream_failures_without_exposing_response_or_token(): void
    {
        config(['services.entities.url' => 'https://entities.example.test/search', 'services.entities.token' => 'test-server-secret', 'services.entities.client_id' => '', 'services.entities.client_secret' => '']);
        Http::fake(['entities.example.test/*' => Http::response(['debug' => 'private upstream response'], 401)]);
        $this->actingAs($this->staff())->postJson('/api/entities/search', ['nif' => '500792771'])->assertStatus(502)->assertDontSee('private upstream response')->assertDontSee('test-server-secret')->assertSee('401');
    }

    public function test_shared_request_changes_reject_a_stale_edit_from_another_group_slot(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->staff());
        $this->send([$this->hold('group-a'), $this->hold('group-b', '09:00 - 10:00')])->assertOk();
        $fields = $this->fields() + ['grupo' => 'shared'];
        $this->send([['type' => 'update', 'id' => 'group-a', 'version' => 1, 'data' => $fields], ['type' => 'update', 'id' => 'group-b', 'version' => 1, 'data' => $fields]])->assertOk();
        $this->send([['type' => 'update', 'id' => 'group-a', 'version' => 2, 'data' => ['nome' => 'Updated applicant']]])->assertOk()->assertJsonCount(2, 'data');
        $this->send([['type' => 'update', 'id' => 'group-b', 'version' => 2, 'data' => ['nome' => 'Stale applicant']]])->assertConflict();
        $this->getJson('/api/agenda/group-b')->assertJsonPath('data.nome', 'Updated applicant')->assertJsonPath('data._request_version', 2);
    }

    public function test_import_groups_share_one_request_and_import_changes_invalidate_setting_versions(): void
    {
        $this->actingAs($this->administrator());
        $before = $this->getJson('/api/app/bootstrap')->json('versions');
        $fields = $this->fields() + ['grupo' => 'import-group', 'data' => '2026-10-26'];
        $this->postJson('/api/app/import', ['mode' => 'upsert', 'dados' => ['agend' => [array_merge($fields, ['id' => 'import-a', 'horario' => '08:00 - 09:00']), array_merge($fields, ['id' => 'import-b', 'horario' => '09:00 - 10:00'])], 'config' => ['limiteDia' => 4]]])->assertOk();
        $this->assertDatabaseCount('service_requests', 1);
        $this->patchJson('/api/app/settings', ['changes' => ['limiteDia' => 6], 'versions' => $before])->assertConflict();
    }

    private function configureEntitiesClient(): void
    {
        config(['services.entities.url' => 'https://entities.example.test/search', 'services.entities.token_url' => 'https://entities.example.test/oauth/token', 'services.entities.client_id' => '5', 'services.entities.client_secret' => 'oauth-test-secret', 'services.entities.scope' => '', 'services.entities.token' => 'obsolete-token']);
        Http::preventStrayRequests();
        $this->actingAs($this->staff());
    }

    public function test_entities_client_authenticates_server_side_and_reuses_token_until_expiry(): void
    {
        $this->configureEntitiesClient();
        Http::fake([
            'entities.example.test/oauth/token' => Http::response(['access_token' => 'issued-token', 'token_type' => 'Bearer', 'expires_in' => 120]),
            'entities.example.test/search' => Http::response(['data' => []]),
        ]);
        $this->postJson('/api/entities/search', ['nif' => '500792771'])->assertOk()->assertExactJson(['data' => []]);
        $this->postJson('/api/entities/search', ['nif' => '500792771'])->assertOk();
        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => $request->url() === 'https://entities.example.test/oauth/token' && $request['grant_type'] === 'client_credentials' && $request['client_id'] === '5' && $request['client_secret'] === 'oauth-test-secret' && $request->hasHeader('Content-Type', 'application/x-www-form-urlencoded'));
        Http::assertSent(fn ($request) => $request->url() === 'https://entities.example.test/search' && $request->hasHeader('Authorization', 'Bearer issued-token') && ! isset($request['client_secret']));
        $this->travel(121)->seconds();
        $this->postJson('/api/entities/search', ['nif' => '500792771'])->assertOk();
        Http::assertSentCount(5);
        $this->get('/remocao-pedido')->assertOk()->assertDontSee('oauth-test-secret')->assertDontSee('issued-token');
    }

    public function test_entities_client_renews_a_rejected_token_and_retries_search_once(): void
    {
        $this->configureEntitiesClient();
        Http::fake([
            'entities.example.test/oauth/token' => Http::sequence()->push(['access_token' => 'first-token', 'expires_in' => 3600])->push(['access_token' => 'renewed-token', 'expires_in' => 3600]),
            'entities.example.test/search' => Http::sequence()->push([], 401)->push(['data' => [['id' => 1]]]),
        ]);
        $this->postJson('/api/entities/search', ['nif' => '500792771'])->assertOk()->assertJsonPath('data.0.id', 1);
        Http::assertSentCount(4);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer renewed-token'));
    }

    public function test_entities_oauth_failure_does_not_expose_upstream_debug_or_credentials(): void
    {
        $this->configureEntitiesClient();
        Http::fake(['entities.example.test/oauth/token' => Http::response(['error' => 'invalid_client', 'debug' => 'oauth-test-secret'], 401)]);
        $this->postJson('/api/entities/search', ['nif' => '500792771'])->assertStatus(502)->assertSee('401')->assertDontSee('oauth-test-secret')->assertDontSee('invalid_client');
        Http::assertSentCount(1);
    }

    public function test_entities_scope_is_sent_when_requesting_a_token_and_forbidden_search_is_not_retried(): void
    {
        $this->configureEntitiesClient();
        config(['services.entities.scope' => 'see-entities']);
        Http::fake([
            'entities.example.test/oauth/token' => Http::response(['access_token' => 'issued-token', 'expires_in' => 3600]),
            'entities.example.test/search' => Http::response(['message' => 'Invalid scope(s) provided.'], 403),
        ]);
        $this->postJson('/api/entities/search', ['nif' => '500792771'])->assertStatus(502)->assertSee('DSI');
        Http::assertSent(fn ($request) => $request->url() === 'https://entities.example.test/oauth/token' && $request['scope'] === 'see-entities');
        Http::assertSentCount(2);
    }

    public function test_entities_invalid_token_response_is_rejected_before_search(): void
    {
        $this->configureEntitiesClient();
        Http::fake(['entities.example.test/oauth/token' => Http::response(['access_token' => '', 'expires_in' => 3600])]);
        $this->postJson('/api/entities/search', ['nif' => '500792771'])->assertStatus(502);
        Http::assertSentCount(1);
    }

    public function test_entities_repeated_unauthorized_search_stops_after_one_renewal(): void
    {
        $this->configureEntitiesClient();
        Http::fake([
            'entities.example.test/oauth/token' => Http::response(['access_token' => 'issued-token', 'expires_in' => 3600]),
            'entities.example.test/search' => Http::response([], 401),
        ]);
        $this->postJson('/api/entities/search', ['nif' => '500792771'])->assertStatus(502)->assertSee('401');
        Http::assertSentCount(4);
    }

    public function test_operators_add_waste_types_to_the_shared_list_and_administrators_edit_it_in_settings(): void
    {
        $this->actingAs($this->staff())->postJson('/api/app/waste-types', ['nome' => 'estendal'])
            ->assertOk()->assertJsonPath('nome', 'Estendal')->assertJsonFragment(['Sofá']);
        $this->actingAs($this->staff())->postJson('/api/app/waste-types', ['nome' => 'ESTENDAL'])->assertOk()->assertJsonPath('nome', 'Estendal');
        $list = json_decode((string) DB::table('application_settings')->where('key', 'residuos')->value('value'), true);
        $this->assertSame(1, count(array_filter($list, fn ($item) => $item === 'Estendal')));
        $this->actingAs($this->staff())->patchJson('/api/app/settings', ['changes' => ['residuos' => ['Sofá']], 'versions' => []])->assertForbidden();
    }

    public function test_waste_types_are_added_one_at_a_time_without_quantities(): void
    {
        $this->actingAs($this->staff())->postJson('/api/app/waste-types', ['nome' => '2 x cadeira de praia'])
            ->assertOk()->assertJsonPath('nome', 'Cadeira de praia');
        $this->actingAs($this->staff())->postJson('/api/app/waste-types', ['nome' => '1 mala, 1 televisão e 1 mesa'])->assertStatus(422);
        $list = json_decode((string) DB::table('application_settings')->where('key', 'residuos')->value('value'), true);
        $this->assertContains('Cadeira de praia', $list);
        $this->assertSame([], array_values(array_filter($list, fn ($item) => str_contains((string) $item, ','))));
    }

    public function test_sentences_are_refused_and_items_added_by_operators_stay_for_review(): void
    {
        $this->actingAs($this->staff())->postJson('/api/app/waste-types', ['nome' => 'pedido de recolha de lixo para municipe'])->assertStatus(422);
        $this->actingAs($this->staff())->postJson('/api/app/waste-types', ['nome' => 'Frigorífico avariado na cozinha do rés'])->assertStatus(422);
        $this->actingAs($this->staff())->postJson('/api/app/waste-types', ['nome' => 'Mesa 2'])->assertStatus(422);
        $this->actingAs($this->staff())->postJson('/api/app/waste-types', ['nome' => 'Desumidificador'])->assertOk()->assertJsonPath('config.residuosRever', ['Desumidificador']);
        $admin = $this->administrator();
        $versions = $this->actingAs($admin)->postJson('/api/app/waste-types', ['nome' => 'Estendal'])->assertOk()->assertJsonPath('config.residuosRever', ['Desumidificador'])->json('versions');
        $this->actingAs($admin)->patchJson('/api/app/settings', ['changes' => ['residuosRever' => []], 'versions' => $versions])->assertOk();
        $this->assertSame([], json_decode((string) DB::table('application_settings')->where('key', 'residuosRever')->value('value'), true));
    }
}
