<?php

return [
    'public_key' => env('SEERBIT_PUBLIC_KEY'),
    'secret_key' => env('SEERBIT_SECRET_KEY'),
    'token' => env('SEERBIT_TOKEN'),
    // Keep the payment log out of public/: it records customer emails and the API token.
    'logger_path' => env('SEERBIT_LOGGER_PATH', storage_path('logs')),
    'logger' => env('SEERBIT_LOGGER'),
];
