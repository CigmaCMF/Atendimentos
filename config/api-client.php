<?php

return [
    'url' => env('STATIC_CLIENT_API_URL', 'https://site-stg-remocao-pedido.funchal.pt'),
    'token_minutes' => max(1, min(1440, (int) env('STATIC_CLIENT_TOKEN_MINUTES', 480))),
    'inspection_username' => 'claude',
    'inspection_token_file' => storage_path('app/private/claude-api-token'),
];
