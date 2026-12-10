<?php

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_origins' => array_values(array_filter([
        ...explode(',', env('API_ALLOWED_ORIGINS', 'https://site-stg-remocao-pedido.funchal.pt,http://localhost:42922')),
        env('API_ALLOW_FILE_ORIGIN', true) ? 'null' : null,
    ])),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-CSRF-TOKEN', 'X-Requested-With'],
    'exposed_headers' => ['Content-Disposition', 'Retry-After'],
    'max_age' => 600,
    'supports_credentials' => false,
];
