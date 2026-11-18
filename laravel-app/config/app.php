<?php

return [
    'name' => env('APP_NAME', 'LabKeep ITMA II'),
    'env' => env('APP_ENV', 'local'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost:5000'),
    'timezone' => env('APP_TIMEZONE', 'America/Mexico_City'),
    'locale' => 'es',
    'fallback_locale' => 'en',
    'cipher_key' => env('APP_CIPHER_KEY', 'itma2-super-secret-key-laboratorio'),
    'data_dir' => env('LABKEEP_DATA_DIR', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database'),
    'static_dir' => env('LABKEEP_STATIC_DIR', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'static'),
    'session_lifetime_minutes' => (int) env('SESSION_LIFETIME', 480),
    'cors_extra_origins' => env('CORS_EXTRA_ORIGINS', ''),
];
