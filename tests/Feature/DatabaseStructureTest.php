<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseStructureTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function administrator(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', 'administrator')->firstOrFail());

        return $user;
    }

    public function test_json_import_creates_operator_accounts_and_preserves_existing_credentials_and_roles(): void
    {
        $admin = $this->administrator();
        $password = $admin->password;
        $rows = [
            ['id' => 'json-slot-1', 'data' => '2026-10-26', 'horario' => '08:00 - 09:00', 'codigo' => 'FNC/1/26', 'utilizador' => $admin->username],
            ['id' => 'json-slot-2', 'data' => '2026-10-26', 'horario' => '09:00 - 10:00', 'codigo' => 'FNC/2/26', 'utilizador' => 'inferred-user'],
        ];
        $body = ['mode' => 'upsert', 'dados' => ['agend' => $rows, 'utilizadores' => [
            ['id' => 'json-listed-user', 'utilizador' => 'listed-user', 'nome' => 'Listed Operator', 'email' => 'listed@example.test'],
        ]]];
        $this->actingAs($admin)->postJson('/api/app/import', $body)->assertOk();
        $this->postJson('/api/app/import', $body)->assertOk();
        $this->assertDatabaseCount('users', 3);
        $this->assertSame($password, $admin->fresh()->password);
        $this->assertTrue($admin->fresh()->isAdministrator());
        $this->assertSame($admin->public_id, $admin->fresh()->public_id);
        $this->assertSame($admin->name, $admin->fresh()->name);
        foreach (['listed-user', 'inferred-user'] as $login) {
            $user = User::where('username', $login)->firstOrFail();
            $this->assertTrue($user->is_operator);
            $this->assertNull($user->password);
            $this->assertFalse($user->isAdministrator());
        }
        $this->getJson('/api/app/bootstrap')->assertOk()->assertJsonCount(3, 'utilizadores');
    }

    public function test_team_accounts_are_seeded_idempotently_without_placeholder_passwords(): void
    {
        $this->seed(DatabaseSeeder::class);
        $count = User::count();
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->assertTrue($admin->isAdministrator());
        $this->assertNotEmpty($admin->public_id);
        $this->assertNull($admin->password);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($count, User::count());
        $this->assertSame($admin->id, User::where('username', 'admin')->value('id'));
    }

    public function test_directory_reuses_an_account_and_removal_preserves_its_access_and_history(): void
    {
        $admin = $this->administrator();
        $account = User::factory()->create(['username' => 'directory-staff']);
        $this->actingAs($admin);
        $row = $this->postJson('/api/app/resources/utilizadores', ['operations' => [['id' => 'directory-entry', 'type' => 'create', 'data' => ['utilizador' => $account->username, 'nome' => 'Updated staff name']]]])
            ->assertOk()->json('data.0');
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseHas('users', ['id' => $account->id, 'name' => 'Updated staff name', 'is_operator' => true]);

        $this->postJson('/api/app/resources/utilizadores', ['operations' => [['id' => $row['id'], 'type' => 'delete', 'version' => $row['_version']]]])->assertOk();

        $this->assertDatabaseHas('users', ['id' => $account->id, 'active' => true, 'is_operator' => false]);
        $this->actingAs($account->fresh())->getJson('/api/app/bootstrap')->assertOk()->assertJsonCount(0, 'utilizadores');
    }

    public function test_group_import_cannot_overwrite_a_shared_request_edited_through_another_slot(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->administrator());
        $fields = ['data' => '2026-10-26', 'codigo' => 'FNC-GROUP-26', 'nome' => 'Applicant', 'nif' => '123456789', 'telefone' => '291000000', 'morada' => 'Address', 'freguesia' => 'Sé', 'objetos' => 'Chair', 'grupo' => 'shared-group', 'historico' => 'Original history'];
        $rows = [['id' => 'first', 'horario' => '08:00 - 09:00'] + $fields, ['id' => 'second', 'horario' => '09:00 - 10:00'] + $fields];
        $this->postJson('/api/app/import', ['mode' => 'upsert', 'dados' => ['agend' => $rows]])->assertOk();
        $first = $this->getJson('/api/agenda/first')->json('data');
        $this->postJson('/api/agenda/transactions', ['request_id' => (string) Str::uuid(), 'session' => 'test', 'operations' => [['id' => 'first', 'type' => 'update', 'version' => $first['_version'], 'request_version' => $first['_request_version'], 'data' => ['nome' => 'Edited applicant']]]])->assertOk();

        $this->postJson('/api/app/import', ['mode' => 'upsert', 'dados' => ['agend' => [$rows[1]]]])->assertOk()->assertJsonPath('result.imported.maintained', 1);

        $this->getJson('/api/agenda/second')->assertOk()->assertJsonPath('data.nome', 'Edited applicant');
        $this->assertDatabaseCount('service_requests', 1);
        $this->assertDatabaseCount('booking_groups', 1);
        $this->assertDatabaseCount('service_days', 1);
    }

    public function test_history_has_one_source_and_import_does_not_duplicate_it(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->administrator());
        $body = ['mode' => 'upsert', 'dados' => ['agend' => [['id' => 'history', 'data' => '2026-10-26', 'horario' => '08:00 - 09:00', 'codigo' => 'FNC-1-26', 'nome' => 'Applicant', 'historico' => "Imported first event\n\nImported second event"]]]];
        $this->postJson('/api/app/import', $body)->assertOk();
        $this->postJson('/api/app/import', $body)->assertOk();

        $this->getJson('/api/agenda/history')->assertOk()->assertJsonPath('data.historico', $body['dados']['agend'][0]['historico']);
        $this->assertDatabaseCount('appointment_events', 1);
        $this->assertSame('imported', DB::table('appointment_events')->value('event_type'));
    }

    public function test_print_log_links_to_its_private_service_sheet_and_rejects_another_date(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $id = $this->postJson('/api/documents', ['owner' => 'folha:2026-10-26', 'file' => UploadedFile::fake()->createWithContent('sheet.pdf', "%PDF-1.4\nSheet")])->assertCreated()->json('id');
        $this->postJson('/api/app/resources/impressoes', ['operations' => [['id' => 'print', 'type' => 'create', 'data' => ['data' => '2026-10-26', 'ficheiro' => 'sheet.pdf', 'documento' => $id]]]])->assertOk();
        $this->assertDatabaseHas('print_logs', ['public_id' => 'print', 'document_id' => $id]);
        $this->assertDatabaseHas('documents', ['id' => $id, 'kind' => 'service_sheet', 'service_date' => '2026-10-26', 'appointment_id' => null]);

        $this->postJson('/api/app/resources/impressoes', ['operations' => [['id' => 'wrong-date', 'type' => 'create', 'data' => ['data' => '2026-10-27', 'documento' => $id]]]])->assertUnprocessable();
        $this->getJson('/api/documents?owner=pedido:missing')->assertNotFound();
    }

    public function test_expired_temporary_rows_are_not_restored_as_bookings(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs($this->administrator());
        $this->postJson('/api/app/import', ['mode' => 'upsert', 'dados' => ['agend' => [['id' => 'expired', 'data' => '2026-10-26', 'horario' => '08:00 - 09:00', 'codigo' => 'A agendar', 'ate' => now()->subMinute()->getTimestampMs()]]]])
            ->assertOk()->assertJsonPath('result.imported.expired_skipped', 1);
        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('service_requests', 0);
    }
}
