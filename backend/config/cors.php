<?php

$localOrigins = env('APP_ENV', 'production') === 'local' ? [
    'http://localhost:5173',
    'http://127.0.0.1:5173',
    'http://localhost:5174',
    'http://127.0.0.1:5174',
] : [];

return [
    'paths' => ['api/v1', 'api/v1/*', 'v1', 'v1/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter([
        env('PUBLIC_SITE_ORIGIN'),
        env('FRONTEND_URL'),
        'https://atelietech.com.br',
        'https://www.atelietech.com.br',
        'https://atelietech.online',
        'https://www.atelietech.online',
        ...$localOrigins,
    ])),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
