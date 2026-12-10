<?php

return [
    'enabled' => (bool) env('MCP_ARTISAN_ENABLED', false),
    'token' => env('MCP_ARTISAN_TOKEN', ''),
    'client_token' => env('MCP_ARTISAN_CLIENT_TOKEN', ''),
    'control_store' => env('MCP_ARTISAN_CONTROL_STORE', 'file'),
    'php_binary' => env('MCP_ARTISAN_PHP_BINARY', PHP_BINDIR.'/php'),
    'timeout' => max(1, min(60, (int) env('MCP_ARTISAN_TIMEOUT', 30))),
];
