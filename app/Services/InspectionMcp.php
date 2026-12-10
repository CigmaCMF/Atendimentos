<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InspectionMcp
{
    public function reply(array $request, string $url, ?string $token, ?string $operationsToken = null): ?array
    {
        if (! array_key_exists('id', $request)) {
            return null;
        }
        $id = $request['id'];
        if (($request['jsonrpc'] ?? '') !== '2.0' || ! is_string($request['method'] ?? null)) {
            return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32600, 'message' => 'Invalid request']];
        }
        $params = $request['params'] ?? [];
        try {
            $result = match ($request['method']) {
                'initialize' => ['protocolVersion' => in_array($params['protocolVersion'] ?? '', ['2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05'], true) ? $params['protocolVersion'] : '2025-11-25', 'capabilities' => ['tools' => (object) [], 'resources' => (object) []], 'serverInfo' => ['name' => 'cigma-api-inspection', 'version' => '1.0.0'], 'instructions' => ($operationsToken !== null ? 'The operational credential grants ALL registered Artisan commands, including destructive commands and Tinker/PHP execution, with the application process privileges. ' : '').'Use api_documentation before querying. Data may contain personal information; retrieve only what is needed. The inspection credential alone cannot change application data or execute SQL.'],
                'ping' => (object) [],
                'tools/list' => ['tools' => $this->tools($operationsToken !== null)],
                'tools/call' => $this->call($params, $url, $token, $operationsToken),
                'resources/list' => ['resources' => [['uri' => 'cigma://api/openapi', 'name' => 'CIGMA API documentation', 'mimeType' => 'application/json'], ['uri' => 'cigma://api/schema', 'name' => 'Domain database schema', 'mimeType' => 'application/json']]],
                'resources/read' => ['contents' => [['uri' => $params['uri'] ?? '', 'mimeType' => 'application/json', 'text' => json_encode($this->get(match ($params['uri'] ?? '') {
                    'cigma://api/openapi' => '/docs', 'cigma://api/schema' => '/inspection/schema', default => throw new \InvalidArgumentException('Unknown resource')
                }, [], $url, $token), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]]],
                default => null,
            };
            if ($result === null) {
                return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32601, 'message' => 'Method not found']];
            }

            return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
        } catch (ValidationException $exception) {
            return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32602, 'message' => implode(' ', $exception->validator->errors()->all())]];
        } catch (\Throwable $exception) {
            return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32602, 'message' => $exception instanceof \InvalidArgumentException ? $exception->getMessage() : 'The API request could not be completed. Check connectivity and the inspection token.']];
        }
    }

    private function tools(bool $operations = false): array
    {
        $empty = ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false];
        $agenda = ['from', 'to', 'q', 'nif', 'code', 'estado', 'periodo'];
        $properties = array_fill_keys($agenda, ['type' => 'string']);
        $properties += ['page' => ['type' => 'integer', 'minimum' => 1], 'per_page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 25]];
        $definitions = [
            ['api_documentation', 'Read the complete OpenAPI route catalog, authentication and application workflows.', $empty],
            ['query_agenda', 'Query paginated appointments by date, text, NIF, code or state. No SQL.', ['type' => 'object', 'properties' => $properties, 'additionalProperties' => false]],
            ['statistics', 'Get request statistics by service year/month, including status and parish breakdown.', ['type' => 'object', 'properties' => ['year' => ['type' => 'string'], 'month' => ['type' => 'string']], 'additionalProperties' => false]],
            ['database_schema', 'Read domain table columns and foreign keys. No settings, passwords, tokens or SQL execution.', $empty],
        ];

        $tools = array_map(fn (array $tool): array => ['name' => $tool[0], 'description' => $tool[1], 'inputSchema' => $tool[2], 'annotations' => ['readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => true]], $definitions);
        if ($operations) {
            foreach ($this->operationTools() as $tool) {
                $tools[] = $tool;
            }
        }

        return $tools;
    }

    private function call(array $params, string $url, ?string $token, ?string $operationsToken): array
    {
        $name = $params['name'] ?? '';
        if ($operationsToken !== null && str_starts_with($name, 'artisan_')) {
            return $this->callOperation($params, $url, $operationsToken);
        }
        $arguments = $params['arguments'] ?? [];
        if (! is_array($arguments)) {
            throw new \InvalidArgumentException('Arguments must be an object.');
        }
        [$path, $rules] = match ($name) {
            'api_documentation' => ['/docs', []],
            'database_schema' => ['/inspection/schema', []],
            'statistics' => ['/inspection/statistics', ['year' => ['sometimes', 'regex:/^(all|\d{4})$/'], 'month' => ['sometimes', 'regex:/^(0[1-9]|1[0-2])$/']]],
            'query_agenda' => ['/inspection/agenda', ['from' => ['sometimes', 'date_format:Y-m-d'], 'to' => ['sometimes', 'date_format:Y-m-d'], 'q' => ['sometimes', 'string', 'max:200'], 'nif' => ['sometimes', 'string', 'max:32'], 'code' => ['sometimes', 'string', 'max:80'], 'estado' => ['sometimes', 'string', 'max:40'], 'periodo' => ['sometimes', 'in:todos,futuros,passados'], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:200']]],
            default => throw new \InvalidArgumentException('Unknown tool'),
        };
        if (array_diff(array_keys($arguments), array_keys($rules)) !== []) {
            throw new \InvalidArgumentException('Unknown query parameter.');
        }
        $query = Validator::make($arguments, $rules)->validate();
        try {
            $data = $this->get($path, $query, $url, $token);

            return ['content' => [['type' => 'text', 'text' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]]];
        } catch (\Throwable) {
            return ['isError' => true, 'content' => [['type' => 'text', 'text' => 'API request failed. Check the URL, network, active account and unexpired inspection:read token.']]];
        }
    }

    private function operationTools(): array
    {
        $empty = ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false];
        $definitions = [
            ['artisan_run', 'Run ANY registered Artisan command with the application process privileges. Includes destructive commands, migrations, seeders and Tinker. Token holders are responsible for their commands.', ['type' => 'object', 'required' => ['command'], 'properties' => ['command' => ['type' => 'string', 'description' => 'Registered Artisan command name; use list for discovery.'], 'arguments' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Individual CLI arguments/options, not a shell command string.']], 'additionalProperties' => false], false],
            ['artisan_routes', 'Inspect application routes with approved path/method filters.', ['type' => 'object', 'properties' => ['path' => ['type' => 'string'], 'method' => ['type' => 'string', 'enum' => ['GET', 'POST', 'PATCH', 'PUT', 'DELETE', 'OPTIONS', 'HEAD']]], 'additionalProperties' => false], true],
            ['artisan_schedules', 'Inspect registered scheduled tasks without executing them.', $empty, true],
            ['artisan_build_client', 'Rebuild public/index.html from the shared application sources using server configuration.', $empty, false],
            ['artisan_access_tests', 'Run the approved access test suite against isolated in-memory SQLite; no custom files, filters or commands.', $empty, false],
        ];

        return array_map(fn (array $tool): array => ['name' => $tool[0], 'description' => $tool[1], 'inputSchema' => $tool[2], 'annotations' => ['readOnlyHint' => $tool[3], 'destructiveHint' => $tool[0] === 'artisan_run', 'idempotentHint' => $tool[0] !== 'artisan_run', 'openWorldHint' => true]], $definitions);
    }

    private function callOperation(array $params, string $url, string $token): array
    {
        $operation = match ($params['name']) {
            'artisan_run' => 'run',
            'artisan_routes' => 'routes', 'artisan_schedules' => 'schedules', 'artisan_build_client' => 'build-client', 'artisan_access_tests' => 'tests',
            default => throw new \InvalidArgumentException('Unknown operational tool.'),
        };
        $arguments = $params['arguments'] ?? [];
        if (! is_array($arguments) || array_diff(array_keys($arguments), $operation === 'run' ? ['command', 'arguments'] : ($operation === 'routes' ? ['path', 'method'] : [])) !== []) {
            throw new \InvalidArgumentException('Use command and arguments for artisan_run, or the shortcut parameters.');
        }
        try {
            $response = Http::acceptJson()->withToken($token)->connectTimeout(5)->timeout(config('mcp-artisan.timeout') + 10)
                ->withOptions(['allow_redirects' => false])->post(rtrim($url, '/').'/api/mcp/artisan', ['operation' => $operation, 'parameters' => $arguments]);
            if (! $response->successful()) {
                return ['isError' => true, 'content' => [['type' => 'text', 'text' => 'Operational API returned HTTP '.$response->status().'. Check the environment credential, server enablement, command parameters and rate limits.']]];
            }
            $data = $response->json();

            return ['isError' => ! ($data['successful'] ?? false), 'content' => [['type' => 'text', 'text' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]]];
        } catch (\Throwable) {
            return ['isError' => true, 'content' => [['type' => 'text', 'text' => 'The operational API could not be reached or did not respond in time.']]];
        }
    }

    private function get(string $path, array $query, string $url, ?string $token): array
    {
        $response = Http::acceptJson()->connectTimeout(5)->timeout(30)->withOptions(['allow_redirects' => false])
            ->when($token !== null && $token !== '', fn ($client) => $client->withToken($token))
            ->get(rtrim($url, '/').'/api'.$path, $query);
        if (! $response->successful()) {
            throw new \RuntimeException('API request failed.');
        }

        return $response->json();
    }
}
