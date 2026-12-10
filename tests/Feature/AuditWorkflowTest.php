<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function administrator(): User
    {
        $user = User::factory()->create(['username' => 'audit-admin']);
        $user->roles()->attach(Role::where('name', 'administrator')->firstOrFail());

        return $user;
    }

    public function test_management_pages_require_authentication_and_preserve_route_parameters(): void
    {
        $this->get('/agenda?modo=lista&q=chair&page=2')->assertRedirect('/login');
        $this->actingAs(User::factory()->create());
        foreach (['/' => 'novo', '/agenda?modo=lista&q=chair&page=2' => 'agenda', '/estatisticas?ano=2026&mes=10' => 'estatisticas', '/precos-regras' => 'info', '/registos/example?voltar=%2Fagenda%3Fmodo%3Dlista%26q%3Dchair' => 'reg'] as $url => $view) {
            $this->get($url)->assertOk()->assertViewHas('appPage', fn (array $page): bool => $page['view'] === $view);
        }
        $this->get('/agenda?modo=lista&q=chair&page=2')->assertViewHas('appPage', fn (array $page): bool => $page['params']['q'] === 'chair' && $page['params']['page'] === '2');
        $this->get('/registos/example?voltar=https://outside.example')->assertViewHas('appPage', fn (array $page): bool => $page['returnUrl'] === '/agenda');
    }

    public function test_separated_pages_load_only_their_own_script(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/estatisticas')->assertOk()->assertViewIs('gestion.estatisticas')->assertSee('js/page-estatisticas.js', false);
        $this->get('/agenda')->assertOk()->assertViewIs('gestion')->assertDontSee('js/page-estatisticas.js', false);
    }

    public function test_configuration_is_admin_only_and_invalid_urls_do_not_redirect_in_a_loop(): void
    {
        $this->actingAs(User::factory()->create())->get('/configuracao')->assertForbidden();
        $this->get('/agenda?data=invalid')->assertStatus(400);
        $this->actingAs($this->administrator())->get('/configuracao')->assertOk();
    }

    public function test_inactive_accounts_cannot_keep_using_an_existing_session(): void
    {
        $user = User::factory()->create(['active' => false]);
        $this->actingAs($user)->get('/agenda')->assertForbidden();
        $this->getJson('/api/app/bootstrap')->assertForbidden();
    }

    public function test_first_successful_ldap_login_provisions_an_active_user_and_logs_in(): void
    {
        Http::preventStrayRequests();
        config(['services.ldap.url' => 'https://ldap.example.test/api']);
        Http::fake(['ldap.example.test/*' => Http::response('true')]);
        $this->post('/login', ['username' => 'new-ldap-user', 'password' => 'test-only-password'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['username' => 'new-ldap-user', 'active' => true]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login.succeeded']);
    }

    public function test_failed_ldap_login_does_not_provision_an_account(): void
    {
        config(['services.ldap.url' => 'https://ldap.example.test/api']);
        Http::fake(['ldap.example.test/*' => Http::response('false')]);
        $this->post('/login', ['username' => 'unknown-ldap-user', 'password' => 'test-only-password'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['username' => 'unknown-ldap-user']);
    }

    public function test_import_rejects_invalid_configuration_and_identifiers_without_replacing_data(): void
    {
        $this->actingAs($this->administrator());
        $this->postJson('/api/app/import', ['mode' => 'replace', 'dados' => ['config' => ['limiteDia' => 99]]])->assertUnprocessable();
        $this->postJson('/api/app/import', ['mode' => 'upsert', 'dados' => ['agend' => [['id' => ['invalid'], 'data' => '2026-10-26', 'horario' => '08:00 - 09:00', 'codigo' => 'FNC-1-26']]]])->assertUnprocessable();
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_another_staff_member_can_resume_a_team_reservation_but_the_hold_is_owned_by_its_claimant(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $first = User::factory()->create();
        $second = User::factory()->create();
        $send = fn (array $operations, string $session) => $this->postJson('/api/agenda/transactions', ['request_id' => (string) Str::uuid(), 'session' => $session, 'operations' => $operations]);
        $this->actingAs($first);
        $send([['type' => 'create', 'id' => 'team-reservation', 'data' => ['data' => '2026-10-26', 'horario' => '08:00 - 09:00', 'codigo' => 'Reserva', 'reservaNome' => 'Maria Silva', 'reservaContacto' => '912 345 678']]], 'first')->assertOk();
        $this->actingAs($second);
        $send([['type' => 'update', 'id' => 'team-reservation', 'version' => 1, 'data' => ['codigo' => 'A agendar']]], 'second')->assertOk();
        $this->assertDatabaseHas('appointments', ['public_id' => 'team-reservation', 'created_by_user_id' => $second->id, 'session_key' => 'second']);
        $this->actingAs($first);
        $send([['type' => 'delete', 'id' => 'team-reservation', 'version' => 2]], 'first')->assertConflict();
    }

    public function test_alerts_cannot_end_before_they_start(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/app/resources/alertas', ['operations' => [['type' => 'create', 'id' => 'bad-period', 'data' => ['texto' => 'Test alert', 'inicio' => '2026-10-30', 'fim' => '2026-10-22']]]])->assertUnprocessable();
        $this->assertDatabaseMissing('announcements', ['public_id' => 'bad-period']);
    }

    public function test_public_page_has_a_csrf_token_for_its_browser_api_requests(): void
    {
        $this->get('/pedido')->assertOk()->assertSee('name="csrf-token"', false);
    }

    public function test_multi_resource_replacement_is_atomic_and_does_not_clear_unselected_tables(): void
    {
        $this->actingAs($this->administrator());
        $this->postJson('/api/app/resources/utilizadores', ['operations' => [['type' => 'create', 'id' => 'keep-user', 'data' => ['utilizador' => 'keep-user']]]])->assertOk();
        $this->postJson('/api/app/resources/feriados', ['operations' => [['type' => 'create', 'id' => 'old-holiday', 'data' => ['data' => '2026-12-25', 'desc' => 'Existing holiday']]]])->assertOk();
        $this->postJson('/api/app/import', ['mode' => 'replace', 'resources' => ['agend', 'feriados'], 'dados' => ['agend' => [['id' => 'invalid', 'data' => 'bad', 'horario' => 'bad', 'codigo' => 'bad']], 'feriados' => []]])->assertUnprocessable();
        $this->assertDatabaseHas('holidays', ['public_id' => 'old-holiday']);
        $this->postJson('/api/app/import', ['mode' => 'replace', 'resources' => ['agend', 'feriados'], 'dados' => ['agend' => [], 'feriados' => [['id' => 'new-holiday', 'data' => '2026-12-26', 'desc' => 'New holiday']]]])->assertOk();
        $this->assertDatabaseMissing('holidays', ['public_id' => 'old-holiday']);
        $this->assertDatabaseHas('holidays', ['public_id' => 'new-holiday']);
        $this->assertDatabaseHas('users', ['public_id' => 'keep-user']);
    }

    public function test_confirmed_request_cannot_clear_required_applicant_data_or_become_a_temporary_hold(): void
    {
        $this->travelTo('2026-10-22 10:00:00');
        $this->actingAs(User::factory()->create());
        $send = fn (array $operation) => $this->postJson('/api/agenda/transactions', ['request_id' => (string) Str::uuid(), 'session' => 'audit', 'operations' => [$operation]]);
        $send(['type' => 'create', 'id' => 'confirmed', 'data' => ['data' => '2026-10-26', 'horario' => '08:00 - 09:00', 'codigo' => 'FNC-AUDIT-26', 'nome' => 'Audit', 'nif' => '000000000', 'telefone' => '000000000', 'morada' => 'Audit address', 'freguesia' => 'Sé', 'objetos' => 'Chair']])->assertOk();
        $send(['type' => 'update', 'id' => 'confirmed', 'version' => 1, 'request_version' => 1, 'data' => ['nome' => '']])->assertUnprocessable();
        $send(['type' => 'update', 'id' => 'confirmed', 'version' => 1, 'request_version' => 1, 'data' => ['codigo' => 'A agendar']])->assertUnprocessable();
        $this->assertDatabaseHas('service_requests', ['applicant_name' => 'Audit']);
    }
}
