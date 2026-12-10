<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RequestNumberTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function book(string $id, string $hour, array $data): void
    {
        $send = fn (array $operation) => $this->postJson('/api/agenda/transactions', ['request_id' => (string) Str::uuid(), 'session' => 'workstation-a', 'operations' => [$operation]]);
        $send(['type' => 'create', 'id' => $id, 'data' => ['data' => '2026-10-26', 'horario' => $hour, 'codigo' => 'A agendar']])->assertOk();
        $send(['type' => 'update', 'id' => $id, 'version' => 1, 'request_version' => 1, 'data' => $data + ['nome' => 'Applicant', 'nif' => '123456789', 'telefone' => '291000000', 'morada' => 'Address', 'freguesia' => 'Sé', 'objetos' => 'Chair', 'conditions_informed' => true]])->assertOk();
    }

    public function test_each_request_gets_a_yearly_number_and_the_funchal_alerta_code_is_optional(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs(User::factory()->create());

        $this->book('without-code', '08:00 - 09:00', ['codigo' => 'Pedido', 'codigoFA' => '']);
        $this->book('with-code', '09:00 - 10:00', ['codigo' => 'FNC-1234567-26', 'codigoFA' => 'FNC-1234567-26']);

        $this->assertDatabaseHas('service_requests', ['request_number' => '2026/0001', 'request_code' => null]);
        $this->assertDatabaseHas('service_requests', ['request_number' => '2026/0002', 'request_code' => 'FNC-1234567-26']);
        $this->getJson('/api/agenda/without-code')->assertOk()
            ->assertJsonPath('data.numero', '2026/0001')->assertJsonPath('data.codigoFA', '')->assertJsonPath('data.codigo', '2026/0001');
        $this->getJson('/api/agenda/with-code')->assertOk()
            ->assertJsonPath('data.numero', '2026/0002')->assertJsonPath('data.codigoFA', 'FNC-1234567-26');
        $this->getJson('/api/agenda?q=2026/1')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.numero', '2026/0001');
    }

    public function test_public_requests_without_a_funchal_alerta_code_are_numbered(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->postJson('/api/public/requests', ['applicant_name' => 'Public applicant', 'nif' => '123456789', 'phone' => '291000000', 'address' => 'Address', 'parish' => 'Sé', 'requested_items' => 'Chair', 'service_date' => '2026-10-26', 'starts_at' => '08:00'])
            ->assertCreated()->assertJsonPath('request_number', '2026/0001');

        $this->assertDatabaseHas('service_requests', ['applicant_name' => 'Public applicant', 'request_number' => '2026/0001', 'request_code' => null]);
    }
}
