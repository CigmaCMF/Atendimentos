<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\InspectionMcp;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class StaticClientAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_local_admin_token_login_has_no_cookie_session_and_logout_revokes_the_token(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create(['username' => 'admin', 'password' => 'test-password']);
        $response = $this->withHeader('Origin', 'http://localhost')->postJson('/api/auth/token', ['username' => 'ADMIN', 'password' => 'test-password'])
            ->assertCreated()->assertJsonPath('user.utilizador', 'admin');
        $this->assertFalse($response->headers->has('Set-Cookie'));
        $token = $response->json('token');
        $this->assertSame(['app:access'], $user->tokens()->firstOrFail()->abilities);
        $this->assertNotNull($user->tokens()->firstOrFail()->expires_at);
        $this->withToken($token)->getJson('/api/auth/session')->assertOk()->assertJsonPath('user.utilizador', 'admin');
        Auth::forgetGuards();
        $this->withToken($token)->deleteJson('/api/auth/session')->assertOk();
        $this->assertSame(0, $user->tokens()->count());
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/app/bootstrap')->assertUnauthorized();
        $this->assertDatabaseHas('audit_logs', ['actor_user_id' => $user->id, 'action' => 'auth.logout']);
        Http::assertNothingSent();
    }

    public function test_application_token_can_book_a_request_and_read_it_without_a_cookie_session(): void
    {
        Http::preventStrayRequests();
        $this->travelTo(CarbonImmutable::parse('2026-10-25 12:00:00'));
        $user = User::factory()->create();
        $token = $user->createToken('static-client', ['app:access'], now()->addDay())->plainTextToken;
        $this->withToken($token)->postJson('/api/agenda/transactions', [
            'request_id' => (string) Str::uuid(), 'session' => 'static-browser-tab',
            'operations' => [['type' => 'create', 'id' => 'static-booking', 'data' => ['data' => '2026-10-26', 'horario' => '08:00 - 09:00', 'codigo' => 'A agendar']]],
        ])->assertOk();
        Auth::forgetGuards();
        $this->withToken($token)->postJson('/api/agenda/transactions', [
            'request_id' => (string) Str::uuid(), 'session' => 'static-browser-tab',
            'operations' => [['type' => 'update', 'id' => 'static-booking', 'version' => 1, 'data' => ['codigo' => 'FNC-123456-26', 'nome' => 'Test Applicant', 'nif' => '123456789', 'telefone' => '291000000', 'morada' => 'Test address', 'freguesia' => 'Sé', 'objetos' => 'Test chair', 'conditions_informed' => true]]],
        ])->assertOk();
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/agenda/static-booking')->assertOk()->assertJsonPath('data.codigo', 'FNC-123456-26');
        $this->assertDatabaseHas('appointments', ['public_id' => 'static-booking', 'status' => 'confirmed', 'created_by_user_id' => $user->id]);
        $this->assertDatabaseHas('service_requests', ['request_code' => 'FNC-123456-26', 'conditions_informed_by_user_id' => $user->id]);
        Http::assertNothingSent();
    }

    public function test_invalid_admin_password_does_not_fall_back_to_ldap(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create(['username' => 'admin', 'password' => 'right-password']);
        $this->postJson('/api/auth/token', ['username' => 'admin', 'password' => 'wrong-password'])->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->assertSame(0, $user->tokens()->count());
        Http::assertNothingSent();
    }

    public function test_ldap_login_creates_a_user_but_refuses_an_inactive_user(): void
    {
        Http::preventStrayRequests();
        Http::fake([rtrim(config('services.ldap.url'), '/').'/ldap-connect' => Http::response('true')]);
        $this->postJson('/api/auth/token', ['username' => 'new-staff', 'password' => 'ldap-password'])->assertCreated()->assertJsonPath('user.utilizador', 'new-staff');
        $user = User::query()->where('username', 'new-staff')->firstOrFail();
        $user->active = false;
        $user->save();
        $this->postJson('/api/auth/token', ['username' => 'new-staff', 'password' => 'ldap-password'])->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->assertSame(1, $user->tokens()->count());
        Http::assertSentCount(2);
    }

    public function test_inspection_token_reads_bounded_domain_data_but_cannot_access_application_routes(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('claude-inspection', ['inspection:read'], now()->addDay())->plainTextToken;
        $this->withToken($token)->getJson('/api/inspection/agenda?per_page=1')->assertOk()->assertJsonPath('meta.per_page', 1);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/inspection/schema')->assertOk()->assertJsonStructure(['tables' => ['appointments', 'service_requests', 'request_notifications']])->assertJsonMissingPath('tables.users')->assertJsonMissingPath('tables.personal_access_tokens')->assertJsonMissingPath('tables.application_settings');
        foreach ([['GET', '/api/app/bootstrap'], ['GET', '/api/documents'], ['POST', '/api/agenda/transactions'], ['POST', '/api/agenda/example/notifications'], ['POST', '/api/app/email-templates']] as [$method, $path]) {
            Auth::forgetGuards();
            $this->withToken($token)->json($method, $path)->assertForbidden();
        }
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/inspection/agenda?per_page=201')->assertUnprocessable();
    }

    public function test_application_token_cannot_use_inspection_and_expired_tokens_cannot_use_application(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $token = $user->createToken('static-client', ['app:access'], now()->addMinute())->plainTextToken;
        $this->withToken($token)->getJson('/api/inspection/schema')->assertForbidden();
        Auth::forgetGuards();
        $this->travel(2)->minutes();
        $this->withToken($token)->getJson('/api/app/bootstrap')->assertUnauthorized();
    }

    public function test_invalid_bearer_token_cannot_fall_back_to_an_authenticated_web_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->withToken('invalid-token')->getJson('/api/app/bootstrap')->assertUnauthorized();
    }

    public function test_cors_allows_file_origin_without_ambient_cookies_and_rejects_unknown_origins(): void
    {
        $this->withHeaders(['Origin' => 'null', 'Access-Control-Request-Method' => 'POST', 'Access-Control-Request-Headers' => 'authorization,content-type'])->options('/api/agenda/transactions')->assertHeader('Access-Control-Allow-Origin', 'null')->assertHeaderMissing('Access-Control-Allow-Credentials');
        $this->withHeaders(['Origin' => 'https://untrusted.example', 'Access-Control-Request-Method' => 'POST'])->options('/api/agenda/transactions')->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_api_documentation_lists_real_routes_and_explains_the_token_boundary(): void
    {
        $this->getJson('/api/docs')->assertOk()->assertJsonPath('openapi', '3.1.0')->assertJsonStructure(['paths' => ['/api/auth/token', '/api/agenda/transactions', '/api/inspection/schema', '/api/app/email-templates/{template}/test'], 'x-workflows' => ['boot', 'transaction', 'notifications', 'inspection']]);
    }

    public function test_inspection_command_creates_and_rotates_private_tokens_without_an_admin_or_password(): void
    {
        Storage::fake('local');
        $path = Storage::disk('local')->path('claude-token');
        config(['api-client.inspection_token_file' => $path]);
        $this->artisan('api:inspection-token', ['--days' => 2])->assertSuccessful();
        $user = User::query()->where('username', 'claude')->firstOrFail();
        $first = file_get_contents($path);
        $this->assertSame(['inspection:read'], $user->tokens()->firstOrFail()->abilities);
        $this->assertNull($user->password);
        $this->assertFalse($user->isAdministrator());
        $this->assertSame(0600, fileperms($path) & 0777);
        $this->postJson('/api/auth/token', ['username' => 'claude', 'password' => 'anything'])->assertUnprocessable();
        $this->artisan('api:inspection-token')->assertSuccessful();
        $this->assertNotSame($first, file_get_contents($path));
        $this->assertSame(1, $user->tokens()->count());
        $this->artisan('api:inspection-token', ['--revoke' => true])->assertSuccessful();
        $this->assertSame(0, $user->tokens()->count());
        $this->assertFileDoesNotExist($path);
    }

    public function test_inspection_command_will_not_take_over_an_existing_application_user(): void
    {
        $user = User::factory()->create(['username' => 'claude']);
        $this->artisan('api:inspection-token')->assertFailed();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_mcp_queries_only_allowlisted_get_endpoints_and_refuses_sql_parameters(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://api.example/api/inspection/agenda*' => Http::response(['data' => [], 'meta' => ['page' => 1]])]);
        $mcp = app(InspectionMcp::class);
        $reply = $mcp->reply(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => 'query_agenda', 'arguments' => ['q' => 'FNC', 'per_page' => 15]]], 'https://api.example', 'private-test-token');
        $this->assertSame(['data' => [], 'meta' => ['page' => 1]], json_decode($reply['result']['content'][0]['text'], true));
        Http::assertSent(fn ($request): bool => $request->method() === 'GET' && $request->hasHeader('Authorization', 'Bearer private-test-token'));
        $rejected = $mcp->reply(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/call', 'params' => ['name' => 'query_agenda', 'arguments' => ['sql' => 'delete from users']]], 'https://api.example', 'private-test-token');
        $this->assertSame(-32602, $rejected['error']['code']);
        Http::assertSentCount(1);
        $this->assertNull($mcp->reply(['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], 'https://api.example', null));
    }
}
