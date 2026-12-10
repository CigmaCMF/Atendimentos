<?php

namespace App\Services;

use App\Http\Middleware\AuthenticateMcpArtisan;
use Illuminate\Support\Facades\Route;

class ApiDocumentation
{
    public function document(): array
    {
        $paths = [];
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/')) {
                continue;
            }
            $path = '/'.$route->uri();
            foreach (array_diff($route->methods(), ['HEAD', 'OPTIONS']) as $method) {
                $middleware = $route->gatherMiddleware();
                $protected = in_array('auth:sanctum', $middleware, true);
                $operations = in_array(AuthenticateMcpArtisan::class, $middleware, true);
                $operation = [
                    'operationId' => strtolower($method).'_'.preg_replace('/[^a-zA-Z0-9]+/', '_', trim($path, '/')),
                    'summary' => $method.' '.$path,
                    'description' => $this->description($path),
                    'tags' => [explode('/', $route->uri())[1]],
                    'security' => $operations ? [['mcpArtisanKey' => []]] : ($protected ? [['bearerAuth' => []]] : []),
                    'x-controller' => $route->getActionName(),
                    'x-middleware' => $middleware,
                    'responses' => [
                        '200' => ['description' => 'Success. JSON unless downloading a document.'],
                        '401' => ['description' => 'Token missing, revoked or expired. Sign in again.'],
                        '403' => ['description' => 'Inactive user, missing token ability or insufficient application permissions.'],
                        '409' => ['description' => 'Concurrent edit or stale row_version/_version. Reload before retrying.'],
                        '422' => ['description' => 'Validation failure: {message, errors: {field: [messages]}}'],
                        '429' => ['description' => 'Rate limit exceeded. Respect Retry-After.'],
                    ],
                ];
                if ($method === 'POST') {
                    $operation['responses']['201'] = ['description' => 'Created, where applicable.'];
                    $operation['responses']['202'] = ['description' => 'Notification accepted for background processing, where applicable.'];
                }
                preg_match_all('/\{([^}]+)\}/', $path, $parameters);
                foreach ($parameters[1] as $parameter) {
                    $operation['parameters'][] = ['name' => $parameter, 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']];
                }
                if ($method === 'GET') {
                    foreach ($this->queryParameters($path) as $name => $schema) {
                        $operation['parameters'][] = ['name' => $name, 'in' => 'query', 'schema' => $schema];
                    }
                }
                if (in_array($method, ['POST', 'PATCH'], true)) {
                    $operation['requestBody'] = ['required' => true, 'content' => ['application/json' => ['schema' => $this->bodySchema($path, $method)]]];
                    if ($path === '/api/documents') {
                        $operation['requestBody']['content'] = ['multipart/form-data' => ['schema' => ['type' => 'object', 'required' => ['owner', 'file'], 'properties' => ['owner' => ['type' => 'string', 'example' => 'folha:2026-11-03'], 'file' => ['type' => 'string', 'format' => 'binary']]]]];
                    }
                    if ($path === '/api/app/email-signatures' || str_starts_with($path, '/api/app/email-signatures/')) {
                        $operation['requestBody']['description'] = 'JSON fields or multipart/form-data with name, body, image_width, row_version and optional PNG/JPEG image (max 2 MB).';
                    }
                }
                $paths[$path][strtolower($method)] = $operation;
            }
        }

        return [
            'openapi' => '3.1.0',
            'info' => ['title' => 'CIGMA Remoções a Pedido API', 'version' => '1.0.0', 'description' => 'Internal municipal application. Static client: POST /api/auth/token (LDAP, or local admin), Bearer token on every request, DELETE /api/auth/session to revoke. Tokens expire after '.config('api-client.token_minutes').' minutes. Browser cookie sessions remain supported. Claude uses a separate inspection:read token, ONLY on /api/inspection/*. No SQL execution endpoint. All normal application routes require app:access. Writes retain existing user/administrator authorization. Notification sends have real effects; tests must use explicit test endpoints and mock SMS configuration.'],
            'servers' => [['url' => rtrim(config('app.url'), '/')]],
            'paths' => $paths,
            'components' => ['securitySchemes' => ['mcpArtisanKey' => ['type' => 'http', 'scheme' => 'bearer', 'description' => 'Dedicated MCP_ARTISAN_TOKEN, enabled explicitly by the server. Not an application or inspection token.'], 'bearerAuth' => ['type' => 'http', 'scheme' => 'bearer', 'description' => 'Expiring Sanctum token. Never embed tokens in HTML or URLs.']]],
            'x-workflows' => [
                'boot' => 'Login, GET /api/auth/session, GET /api/app/bootstrap. Bootstrap returns shared reference data/settings, not all appointments. Load only needed date ranges/pages.',
                'agenda' => 'GET /api/agenda?from=YYYY-MM-DD&to=YYYY-MM-DD&page=1&per_page=25. Calendar mode uses calendar=1. Results: data, meta {total,page,per_page,last_page,states}, revision. Reuse record _version and _request_version when writing.',
                'transaction' => 'Use a unique UUID request_id and a stable per-tab session ID. Retry a lost response with the EXACT SAME request_id and payload. Maximum 50 operations. Hold a slot using codigo="A agendar"; confirm by updating that row with applicant data and conditions_informed=true. GET detail and acquire edit lock before editing existing appointments. HTTP 409 requires reloading.',
                'notifications' => 'Preview first. Sending is explicitly opt-in (enabled=true), requires a unique idempotency_key, appointment_version and request_version. SMS/email recipient can be changed; the API snapshots the recipient and NIF. Queued means accepted, not delivered. Email template editing requires canManageEmail; sending is available to active users.',
                'configuration' => 'PATCH settings uses {changes,versions} from bootstrap. JSON import uses {dados,mode:"upsert"|"replace",resources:[...]}, administrator only. Replacing data is destructive.',
                'inspection' => 'MCP tools expose GET /api/docs and /api/inspection/{agenda,statistics,schema}. Filters are validated; data are paginated. Token cannot send notifications or access application writes. Schema contains domain metadata only, no credentials, settings values or arbitrary SQL.',
            ],
        ];
    }

    private function description(string $path): string
    {
        return match (true) {
            $path === '/api/mcp/artisan' => 'Explicitly enabled MCP operational access, authenticated by a separate environment credential. The operational token permits every registered Artisan command, including migrations, seeders, Tinker and application data changes. Arguments are passed as an array without an intermediate shell.',
            str_contains($path, '/inspection/') => 'Read-only inspection. Requires inspection:read token; cookie sessions are refused.',
            str_contains($path, 'templates'), str_contains($path, 'email-presentation'), str_contains($path, 'email-signatures') => 'Notification template/presentation management. Writes require canManageEmail (authorized administrators). Test endpoints queue an explicit test recipient through Horizon.',
            str_contains($path, '/notifications') => 'Notification history, preview or explicit send. No automatic send on page load. Pending/gateway pending converge to pending states.',
            $path === '/api/agenda/transactions' => 'Atomic, idempotent agenda mutations with optimistic versions and slot locking.',
            $path === '/api/pedidos/search' => 'Orion search: search.value, filters, sort and pagination; default 15 records, maximum limit 100. Includes appointments and latest notification.',
            $path === '/api/app/statistics' => 'Service-date statistics; estado groups all non-cancelled requests under Agendados, with completion details. freg separates non-cancelled/cancelled counts.',
            default => 'See query/body schema and x-controller for the implementing controller. Existing role checks apply in addition to authentication.',
        };
    }

    private function queryParameters(string $path): array
    {
        if (in_array($path, ['/api/agenda', '/api/inspection/agenda'], true)) {
            return [
                'from' => ['type' => 'string', 'format' => 'date'], 'to' => ['type' => 'string', 'format' => 'date'],
                'q' => ['type' => 'string', 'maxLength' => 200], 'nif' => ['type' => 'string', 'maxLength' => 32], 'code' => ['type' => 'string', 'maxLength' => 80],
                'estado' => ['type' => 'string', 'enum' => ['Agendado', 'Realizado', 'Não realizado', 'Cancelado', 'Reservado', 'Tolerância', 'Em agendamento']],
                'page' => ['type' => 'integer', 'minimum' => 1], 'per_page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 25],
                'calendar' => ['type' => 'integer', 'enum' => [0, 1]], 'list' => ['type' => 'integer', 'enum' => [0, 1]],
                'periodo' => ['type' => 'string', 'enum' => ['todos', 'futuros', 'passados']],
            ];
        }
        if (str_contains($path, 'statistics')) {
            return ['year' => ['type' => 'string', 'pattern' => '^(all|[0-9]{4})$'], 'month' => ['type' => 'string', 'pattern' => '^(0[1-9]|1[0-2])$']];
        }
        if ($path === '/api/documents') {
            return ['owner' => ['type' => 'string', 'description' => 'folha:YYYY-MM-DD, pedido:PUBLIC_ID or mapa:PUBLIC_ID']];
        }
        if ($path === '/api/app/resources/{resource}') {
            return ['date' => ['type' => 'string', 'format' => 'date']];
        }

        return [];
    }

    private function bodySchema(string $path, string $method): array
    {
        $object = ['type' => 'object', 'additionalProperties' => true];
        if ($path === '/api/mcp/artisan') {
            return ['type' => 'object', 'required' => ['operation'], 'additionalProperties' => false, 'properties' => ['operation' => ['enum' => ['run', 'routes', 'schedules', 'build-client', 'tests']], 'parameters' => ['type' => 'object', 'additionalProperties' => false, 'properties' => ['command' => ['type' => 'string'], 'arguments' => ['type' => 'array', 'items' => ['type' => 'string']], 'path' => ['type' => 'string'], 'method' => ['enum' => ['GET', 'POST', 'PATCH', 'PUT', 'DELETE', 'OPTIONS', 'HEAD']]]]]];
        }
        if ($path === '/api/auth/token') {
            return ['type' => 'object', 'required' => ['username', 'password'], 'properties' => ['username' => ['type' => 'string', 'maxLength' => 100], 'password' => ['type' => 'string', 'format' => 'password', 'writeOnly' => true, 'maxLength' => 500]]];
        }
        if ($path === '/api/agenda/transactions') {
            return ['type' => 'object', 'required' => ['request_id', 'session', 'operations'], 'properties' => [
                'request_id' => ['type' => 'string', 'format' => 'uuid'], 'session' => ['type' => 'string', 'maxLength' => 80],
                'operations' => ['type' => 'array', 'minItems' => 1, 'maxItems' => 50, 'items' => ['type' => 'object', 'required' => ['type', 'id'], 'properties' => ['type' => ['enum' => ['create', 'update', 'delete']], 'id' => ['type' => 'string'], 'version' => ['type' => 'integer'], 'request_version' => ['type' => 'integer'], 'data' => $object + ['description' => 'data (date), horario (08:00 - 09:00 etc.), codigo, nif, nome, telefone, email, morada, freguesia, objetos, obs, servico, motivo, grupo, bdp, excecao, conditions_informed (boolean).']]]],
            ]];
        }
        if ($path === '/api/entities/search') {
            return ['type' => 'object', 'required' => ['nif'], 'properties' => ['nif' => ['type' => 'string', 'pattern' => '^[0-9]{9}$']]];
        }
        if ($path === '/api/app/settings') {
            return $object + ['required' => ['changes', 'versions'], 'properties' => ['changes' => $object, 'versions' => $object]];
        }
        if ($path === '/api/app/import') {
            return $object + ['required' => ['dados', 'mode'], 'properties' => ['dados' => $object, 'mode' => ['enum' => ['upsert', 'replace']], 'resources' => ['type' => 'array', 'items' => ['enum' => ['agend', 'feriados', 'utilizadores', 'impressoes', 'alertas']]]]];
        }
        if ($path === '/api/pedidos/search') {
            return $object + ['example' => ['search' => ['value' => 'FNC'], 'filters' => [['field' => 'parish', 'operator' => '=', 'value' => 'Sé']], 'sort' => [['field' => 'id', 'direction' => 'desc']]], 'description' => 'Orion: page and limit query parameters; searchable request_code, applicant_name, nif, phone; filterable id, request_code, nif, parish, submission_channel, submitted_at, appointments.service_date/status, notifications.status/type.'];
        }
        if (str_ends_with($path, '/test')) {
            return $object + ['properties' => ['recipient' => ['type' => 'string', 'format' => 'email'], 'row_version' => ['type' => 'integer']]];
        }
        if (str_contains($path, '/notifications') && $method === 'POST' && str_ends_with($path, '/notifications')) {
            return $object + ['required' => ['enabled', 'idempotency_key', 'type', 'event', 'body', 'appointment_version', 'request_version'], 'properties' => ['enabled' => ['const' => true], 'idempotency_key' => ['type' => 'string', 'format' => 'uuid'], 'type' => ['enum' => ['sms', 'email', 'telefone']], 'event' => ['enum' => ['confirmed', 'rescheduled', 'cancelled', 'not_completed', 'information']], 'recipient' => ['type' => 'string'], 'body' => ['type' => 'string'], 'subject' => ['type' => 'string'], 'email_template_id' => ['type' => 'integer'], 'email_template_version' => ['type' => 'integer'], 'sms_template_id' => ['type' => 'integer'], 'sms_template_version' => ['type' => 'integer'], 'appointment_version' => ['type' => 'integer'], 'request_version' => ['type' => 'integer']]];
        }

        return $object;
    }
}
