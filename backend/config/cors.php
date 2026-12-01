<?php

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Must be an explicit origin list, not '*' — credentialed (cookie) requests
    // are rejected by browsers if the server echoes a wildcard origin.
    'allowed_origins' => explode(',', env('FRONTEND_URLS', 'http://localhost:5173')),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // Required for Sanctum's SPA cookie-session auth (docs/07-security.md).
    'supports_credentials' => true,

];
