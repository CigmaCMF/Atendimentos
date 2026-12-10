<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class McpArtisanOperations
{
    public const OPERATIONS = ['run', 'routes', 'schedules', 'build-client', 'tests'];

    public function run(string $operation, array $parameters, Request $request): array
    {
        if ($operation === 'run' && ! array_key_exists($parameters['command'], Artisan::all())) {
            throw ValidationException::withMessages(['parameters.command' => 'This Artisan command is not registered. Use list to discover available commands.']);
        }
        $arguments = match ($operation) {
            'run' => [$parameters['command'], ...($parameters['arguments'] ?? [])],
            'routes' => ['route:list', '--json', '--except-vendor', ...array_filter([
                isset($parameters['path']) ? '--path='.$parameters['path'] : null,
                isset($parameters['method']) ? '--method='.$parameters['method'] : null,
            ])],
            'schedules' => ['schedule:list', '--json'],
            'build-client' => ['client:build'],
            'tests' => ['test', '--compact', 'tests/Feature/StaticClientAccessTest.php'],
            default => throw new \InvalidArgumentException('Unsupported operation.'),
        };
        $timeout = config('mcp-artisan.timeout');
        $lock = Cache::store(config('mcp-artisan.control_store'))->lock('mcp:artisan-operations', $timeout + 10);
        abort_unless($lock->get(), 409, 'Another MCP Artisan operation is running.');
        $id = (string) Str::uuid();
        try {
            $this->audit('started', $id, $operation, $arguments, $request);
            $process = Process::path(base_path())->timeout($timeout)->env($operation === 'tests' ? [
                'APP_ENV' => 'testing', 'APP_CONFIG_CACHE' => storage_path('framework/cache/mcp-tests-'.$id.'.php'),
                'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '',
                'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array', 'SESSION_DRIVER' => 'array',
            ] : []);
            $flags = $arguments[0] === 'test' ? ['--colors=never'] : ['--no-interaction', '--no-ansi'];
            $result = $process->run([config('mcp-artisan.php_binary'), base_path('artisan'), ...$arguments, ...$flags]);
            $output = $this->sanitize($result->output());
            $error = $this->sanitize($result->errorOutput());
            $this->audit('finished', $id, $operation, $arguments, $request, $result->exitCode());

            return ['operation' => $operation, 'command' => $arguments[0], 'request_id' => $id, 'exit_code' => $result->exitCode(), 'successful' => $result->successful(), 'output' => mb_strcut($output, 0, 65536), 'error_output' => mb_strcut($error, 0, 65536), 'truncated' => strlen($output) > 65536 || strlen($error) > 65536];
        } catch (ProcessTimedOutException) {
            $this->audit('timed_out', $id, $operation, $arguments, $request);
            abort(504, 'The Artisan command exceeded its execution time limit.');
        } catch (\Throwable $exception) {
            $this->audit('failed', $id, $operation, $arguments, $request);
            throw $exception;
        } finally {
            $lock->release();
        }
    }

    private function sanitize(string $output): string
    {
        foreach ([config('mcp-artisan.token'), config('mcp-artisan.client_token')] as $secret) {
            if (is_string($secret) && $secret !== '') {
                $output = str_replace($secret, '[REDACTED]', $output);
            }
        }

        return $output;
    }

    private function audit(string $state, string $id, string $operation, array $arguments, Request $request, ?int $exitCode = null): void
    {
        $metadata = ['principal' => 'claude-operations', 'request_id' => $id, 'operation' => $operation, 'command' => $arguments[0], 'argument_count' => count($arguments) - 1, 'exit_code' => $exitCode];
        try {
            DB::table('audit_logs')->insert(['action' => 'mcp.artisan.'.$state, 'ip_address' => $request->ip(), 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now()]);
        } catch (\Throwable) {
            try {
                Log::warning('MCP Artisan database audit unavailable', ['action' => 'mcp.artisan.'.$state, 'ip_address' => $request->ip(), ...$metadata]);
            } catch (\Throwable) {
                error_log('MCP Artisan audit fallback: '.json_encode(['action' => 'mcp.artisan.'.$state, ...$metadata], JSON_THROW_ON_ERROR));
            }
        }
    }
}
