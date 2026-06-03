<?php
return [
    'name' => env('APP_NAME', 'Travel Planner'),
    'env' => env('APP_ENV', 'development'),
    'debug' => env('APP_DEBUG', true),
    'url' => env('APP_URL', 'http://localhost:8000'),
    'jwt_secret' => env('JWT_SECRET', ''),
    'jwt_expiration' => (int) env('JWT_EXPIRATION', 86400),
    'cache_driver' => env('CACHE_DRIVER', 'file'),
    'cache_dir' => env('CACHE_DIR', 'storage/cache'),
    'rate_limit' => [
        'requests' => (int) env('RATE_LIMIT_REQUESTS', 60),
        'window' => (int) env('RATE_LIMIT_WINDOW', 1),
    ],
    'cors' => [
        'allowed_origins' => explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:4200')),
    ],
];
