<?php

namespace App\Console\Commands;

use App\Services\InspectionMcp;
use Illuminate\Console\Command;

class ServeInspectionMcp extends Command
{
    protected $signature = 'api:mcp {--url= : API application origin} {--token-file= : Private inspection token file} {--operations : Enable credential-protected full Artisan access}';

    protected $description = 'Serve API inspection and optional full Artisan access to Claude over MCP stdio.';

    public function handle(InspectionMcp $mcp): int
    {
        $url = rtrim((string) ($this->option('url') ?: config('api-client.url')), '/');
        $parts = parse_url($url);
        if (! $parts || ! isset($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) || ! in_array($parts['path'] ?? '', ['', '/'], true) || (($parts['scheme'] ?? '') !== 'https' && ! (($parts['scheme'] ?? '') === 'http' && in_array($parts['host'], ['localhost', '127.0.0.1', '[::1]'], true)))) {
            fwrite(STDERR, "Use an HTTPS origin, or HTTP localhost.\n");

            return self::FAILURE;
        }
        $path = (string) ($this->option('token-file') ?: config('api-client.inspection_token_file'));
        $token = is_readable($path) ? trim(file_get_contents($path)) : null;
        $operationsToken = $this->option('operations') ? (string) (config('mcp-artisan.client_token') ?: config('mcp-artisan.token')) : null;
        if ($operationsToken !== null && strlen($operationsToken) < 32) {
            fwrite(STDERR, "Configure MCP_ARTISAN_CLIENT_TOKEN (or MCP_ARTISAN_TOKEN locally) with at least 32 characters.\n");

            return self::FAILURE;
        }
        while (($line = fgets(STDIN, 1048577)) !== false) {
            try {
                $request = json_decode($line, true, 64, JSON_THROW_ON_ERROR);
                if (! is_array($request) || array_is_list($request)) {
                    throw new \JsonException('Expected a JSON-RPC object.');
                }
                $reply = $mcp->reply($request, $url, $token, $operationsToken);
            } catch (\JsonException) {
                $reply = ['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32700, 'message' => 'Parse error']];
            }
            if ($reply !== null) {
                fwrite(STDOUT, json_encode($reply, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)."\n");
            }
        }

        return self::SUCCESS;
    }
}
