<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\InspectionMcp;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class McpArtisanAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const KEY = 'test-mcp-operations-credential-0123456789';

    private function enable(): void
    {
        config(['mcp-artisan.enabled' => true, 'mcp-artisan.token' => self::KEY, 'mcp-artisan.control_store' => 'array']);
    }

    public function test_disabled_access_and_missing_or_wrong_credentials_never_execute_a_process(): void
    {
        Process::fake();
        config(['mcp-artisan.enabled' => false]);
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'routes'])->assertNotFound();
        $this->enable();
        $this->withToken('wrong-key')->postJson('/api/mcp/artisan', ['operation' => 'routes'])->assertUnauthorized();
        $this->withHeader('Authorization', '')->postJson('/api/mcp/artisan', ['operation' => 'routes'])->assertUnauthorized();
        config(['mcp-artisan.token' => '']);
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'routes'])->assertStatus(503);
        Process::assertNothingRan();
    }

    public function test_application_and_inspection_tokens_do_not_authorize_operations(): void
    {
        Process::fake();
        $this->enable();
        $user = User::factory()->create();
        foreach (['inspection:read', 'app:access'] as $ability) {
            $token = $user->createToken('test', [$ability])->plainTextToken;
            $this->withToken($token)->postJson('/api/mcp/artisan', ['operation' => 'routes'])->assertUnauthorized();
        }
        Process::assertNothingRan();
    }

    public function test_unknown_commands_and_malformed_argument_vectors_are_rejected(): void
    {
        Process::fake();
        $this->enable();
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'run', 'parameters' => ['command' => 'not:a:registered:command']])->assertUnprocessable();
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'run', 'parameters' => ['command' => 'route:list; touch /tmp/injected']])->assertUnprocessable();
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'run', 'parameters' => ['command' => 'route:list', 'arguments' => ['option' => '--json']]])->assertUnprocessable();
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'run', 'parameters' => ['command' => 'route:list', 'arguments' => [123]]])->assertUnprocessable();
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'run'])->assertUnprocessable();
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'run', 'parameters' => ['command' => 'route:list', 'arguments' => ["invalid\0argument"]]])->assertUnprocessable();
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'routes', 'command' => 'tinker'])->assertUnprocessable();
        Process::assertNothingRan();
    }

    public function test_operational_token_can_dispatch_migrations_seeders_and_tinker_without_an_allowlist(): void
    {
        $this->enable();
        config(['mcp-artisan.allowed_operations' => ['routes']]);
        Process::fake(['*' => Process::result(output: 'Simulated only; command was not executed')]);
        foreach (['migrate:fresh', 'db:seed', 'tinker'] as $command) {
            $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'run', 'parameters' => ['command' => $command, 'arguments' => []]])->assertOk()->assertJsonPath('command', $command)->assertJsonPath('successful', true);
            Process::assertRan([config('mcp-artisan.php_binary'), base_path('artisan'), $command, '--no-interaction', '--no-ansi']);
        }
    }

    public function test_generic_execution_preserves_arguments_and_does_not_audit_their_sensitive_values(): void
    {
        $this->enable();
        Process::fake(['*' => Process::result(output: 'Done')]);
        $arguments = ["--execute=echo 'argument-secret; literal';\n", ''];
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'run', 'parameters' => ['command' => 'tinker', 'arguments' => $arguments]])->assertOk()->assertJsonPath('successful', true);
        Process::assertRan([config('mcp-artisan.php_binary'), base_path('artisan'), 'tinker', ...$arguments, '--no-interaction', '--no-ansi']);
        $metadata = DB::table('audit_logs')->where('action', 'mcp.artisan.started')->value('metadata');
        $this->assertStringNotContainsString('argument-secret', $metadata);
        $this->assertSame('tinker', json_decode($metadata, true)['command']);
        $this->assertSame(2, json_decode($metadata, true)['argument_count']);
    }

    public function test_routes_use_shell_free_arguments_and_audit_without_storing_the_credential(): void
    {
        $this->enable();
        Process::fake(['*' => Process::result(output: 'Route output '.self::KEY)]);
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'routes', 'parameters' => ['path' => 'api', 'method' => 'GET']])->assertOk()->assertJsonPath('successful', true)->assertJsonPath('output', "Route output [REDACTED]\n")->assertHeader('Cache-Control', 'no-store, private');
        Process::assertRan([config('mcp-artisan.php_binary'), base_path('artisan'), 'route:list', '--json', '--except-vendor', '--path=api', '--method=GET', '--no-interaction', '--no-ansi']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'mcp.artisan.started']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'mcp.artisan.finished']);
        $this->assertStringNotContainsString(self::KEY, DB::table('audit_logs')->pluck('metadata')->implode(''));
    }

    public function test_approved_test_suite_uses_a_private_config_path_and_memory_database(): void
    {
        $this->enable();
        Process::fake(['*' => Process::result(output: 'Tests passed')]);
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'tests'])->assertOk()->assertJsonPath('successful', true);
        Process::assertRan(fn ($process): bool => $process->command === [config('mcp-artisan.php_binary'), base_path('artisan'), 'test', '--compact', 'tests/Feature/StaticClientAccessTest.php', '--colors=never']
            && $process->environment['DB_CONNECTION'] === 'sqlite'
            && $process->environment['DB_DATABASE'] === ':memory:'
            && $process->environment['DB_URL'] === ''
            && $process->environment['MAIL_MAILER'] === 'array'
            && $process->environment['APP_ENV'] === 'testing'
            && str_starts_with($process->environment['APP_CONFIG_CACHE'], storage_path('framework/cache/mcp-tests-')));
    }

    public function test_build_and_schedule_commands_have_fixed_arguments_and_return_nonzero_exits(): void
    {
        $this->enable();
        Process::fake(['*' => Process::result(errorOutput: 'Permission denied', exitCode: 1)]);
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'build-client'])->assertOk()->assertJsonPath('successful', false)->assertJsonPath('exit_code', 1);
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'schedules'])->assertOk();
        Process::assertRan([config('mcp-artisan.php_binary'), base_path('artisan'), 'client:build', '--no-interaction', '--no-ansi']);
        Process::assertRan([config('mcp-artisan.php_binary'), base_path('artisan'), 'schedule:list', '--json', '--no-interaction', '--no-ansi']);
    }

    public function test_operations_are_serialized_and_timeout_releases_the_lock(): void
    {
        $this->enable();
        Process::fake();
        $lock = Cache::lock('mcp:artisan-operations', 60);
        $this->assertTrue($lock->get());
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'routes'])->assertConflict();
        Process::assertNothingRan();
        $lock->release();
        $process = new \Symfony\Component\Process\Process(['php', 'artisan']);
        $process->setTimeout(1);
        $exception = new ProcessTimedOutException(new \Symfony\Component\Process\Exception\ProcessTimedOutException($process, \Symfony\Component\Process\Exception\ProcessTimedOutException::TYPE_GENERAL), Process::result());
        Process::fake(fn () => throw $exception);
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'routes'])->assertStatus(504);
        $this->assertDatabaseHas('audit_logs', ['action' => 'mcp.artisan.timed_out']);
        $nextLock = Cache::lock('mcp:artisan-operations', 60);
        $this->assertTrue($nextLock->get());
        $nextLock->release();
    }

    public function test_route_inspection_runs_the_installed_cli_without_changing_application_data(): void
    {
        $this->enable();
        $count = User::query()->count();
        $response = $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'routes', 'parameters' => ['path' => 'api/mcp']])->assertOk()->assertJsonPath('successful', true);
        $routes = json_decode($response->json('output'), true);
        $this->assertSame('api/mcp/artisan', $routes[0]['uri']);
        $this->assertSame($count, User::query()->count());
    }

    public function test_approved_suite_executes_successfully_in_an_isolated_child_process(): void
    {
        $this->enable();
        $user = User::factory()->create();
        $count = User::query()->count();
        $response = $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'tests'])->assertOk();
        $this->assertTrue($response->json('successful'), $response->json('output').$response->json('error_output'));
        $response->assertJsonPath('exit_code', 0);
        $this->assertSame($count, User::query()->count());
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_generic_command_discovery_runs_the_installed_cli(): void
    {
        $this->enable();
        $response = $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'run', 'parameters' => ['command' => 'list', 'arguments' => ['--raw']]])->assertOk()->assertJsonPath('successful', true);
        $this->assertStringContainsString('migrate:fresh', $response->json('output'));
        $this->assertStringContainsString('tinker', $response->json('output'));
    }

    public function test_execution_and_control_state_survive_an_unavailable_audit_database(): void
    {
        $this->enable();
        User::factory()->create();
        Schema::drop('audit_logs');
        Log::spy();
        Process::fake(['*' => Process::result(output: 'Restoration command simulated')]);
        $this->withToken(self::KEY)->postJson('/api/mcp/artisan', ['operation' => 'run', 'parameters' => ['command' => 'migrate', 'arguments' => ['--force']]])->assertOk()->assertJsonPath('successful', true);
        Log::shouldHaveReceived('warning')->twice();
        Process::assertRan([config('mcp-artisan.php_binary'), base_path('artisan'), 'migrate', '--force', '--no-interaction', '--no-ansi']);
    }

    public function test_mcp_operations_are_opt_in_and_use_a_separate_credential(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://api.example/api/mcp/artisan' => Http::response(['successful' => true, 'exit_code' => 0, 'output' => 'routes'])]);
        $mcp = app(InspectionMcp::class);
        $list = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];
        $this->assertCount(4, $mcp->reply($list, 'https://api.example', 'inspection')['result']['tools']);
        $this->assertCount(9, $mcp->reply($list, 'https://api.example', 'inspection', self::KEY)['result']['tools']);
        $request = ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/call', 'params' => ['name' => 'artisan_routes', 'arguments' => ['path' => 'api']]];
        $this->assertArrayHasKey('error', $mcp->reply($request, 'https://api.example', 'inspection'));
        $this->assertFalse($mcp->reply($request, 'https://api.example', 'inspection', self::KEY)['result']['isError']);
        Http::assertSent(fn ($request): bool => $request->method() === 'POST' && $request->hasHeader('Authorization', 'Bearer '.self::KEY) && $request['operation'] === 'routes');
        $request['params'] = ['name' => 'artisan_run', 'arguments' => ['command' => 'tinker', 'arguments' => ['--execute=echo 1;']]];
        $this->assertFalse($mcp->reply($request, 'https://api.example', 'inspection', self::KEY)['result']['isError']);
        Http::assertSent(fn ($request): bool => $request['operation'] === 'run' && $request['parameters']['command'] === 'tinker');
        $request['params'] = ['name' => 'artisan_unregistered_tool', 'arguments' => []];
        $this->assertArrayHasKey('error', $mcp->reply($request, 'https://api.example', 'inspection', self::KEY));
        Http::assertSentCount(2);
    }

    public function test_openapi_marks_operations_as_separately_authenticated(): void
    {
        $this->getJson('/api/docs')->assertOk()->assertJsonPath('paths./api/mcp/artisan.post.security.0.mcpArtisanKey', []);
    }
}
