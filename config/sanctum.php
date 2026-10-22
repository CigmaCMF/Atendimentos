<?php

use Laravel\Sanctum\Sanctum;

return [
    'stateful' => explode(',', sprintf(
        '%s%s%s',
        env('SANCTUM_STATEFUL_DOMAINS', 'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1'),
        Sanctum::currentApplicationUrlWithPort(),
        Sanctum::currentRequestHost(),
    )),
];
