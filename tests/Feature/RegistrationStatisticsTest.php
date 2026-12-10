<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegistrationStatisticsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function book(string $id, string $date, string $hour): void
    {
        $send = fn (array $operation) => $this->postJson('/api/agenda/transactions', ['request_id' => (string) Str::uuid(), 'session' => 'workstation-a', 'operations' => [$operation]]);
        $send(['type' => 'create', 'id' => $id, 'data' => ['data' => $date, 'horario' => $hour, 'codigo' => 'A agendar']])->assertOk();
        $send(['type' => 'update', 'id' => $id, 'version' => 1, 'request_version' => 1, 'data' => ['codigo' => 'Pedido', 'codigoFA' => '', 'nome' => 'Applicant', 'nif' => '123456789', 'telefone' => '291000000', 'morada' => 'Address', 'freguesia' => 'Sé', 'objetos' => 'Chair', 'conditions_informed' => true]])->assertOk();
    }

    public function test_the_registration_tab_places_requests_by_registration_date(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo('2026-10-22 10:00:00');
        $this->book('october-for-october', '2026-10-26', '08:00 - 09:00');
        $this->book('october-for-november', '2026-11-03', '09:00 - 10:00');
        $this->travelTo('2026-11-02 10:00:00');
        $this->book('november-for-november', '2026-11-05', '10:00 - 11:00');

        $this->getJson('/api/app/statistics?year=2026&month=10')->assertOk()
            ->assertJsonPath('base', 'servico')->assertJsonPath('kpis.0.1', 1)->assertJsonPath('kpis.4.0', 'TAXA DE OCUPAÇÃO');
        $this->getJson('/api/app/statistics?year=2026&month=10&base=registo')->assertOk()
            ->assertJsonPath('base', 'registo')
            ->assertJsonPath('kpis.0.1', 2)
            ->assertJsonPath('kpis.4.0', 'SERVIÇO NOUTRO MÊS')
            ->assertJsonPath('kpis.4.1', 1)
            ->assertJsonPath('ocupacao.0', 'TAXA DE OCUPAÇÃO')
            ->assertJsonPath('evol.9.1', 2)
            ->assertJsonPath('evol.10.1', 1);
        $this->get('/estatisticas?base=registo')->assertOk();
        $this->getJson('/api/app/statistics?base=outra')->assertUnprocessable();
    }

    public function test_the_registration_tab_uses_each_slot_registration_date_like_the_workbook(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo('2026-10-22 10:00:00');
        $this->book('slot', '2026-11-03', '09:00 - 10:00');
        /* DATA DO REGISTO of the slot (ANO_MARCAÇÃO / MÊS_MARCAÇÃO in the workbook) wins over the request submission */
        DB::table('appointments')->where('public_id', 'slot')->update(['registered_at' => '2026-09-15 11:00:00']);

        $this->getJson('/api/app/statistics?year=2026&month=09&base=registo')->assertOk()->assertJsonPath('kpis.0.1', 1)->assertJsonPath('freg.0.f', 'Sé');
        $this->getJson('/api/app/statistics?year=2026&month=10&base=registo')->assertOk()->assertJsonPath('kpis.0.1', 0);
    }
}
