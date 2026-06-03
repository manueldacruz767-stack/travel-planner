<?php
return [
    'openweather' => [
        'key' => env('OPENWEATHER_API_KEY', ''),
        'url' => 'https://api.openweathermap.org/data/2.5',
        'timeout' => 10,
    ],
    'exchangerate' => [
        'key' => env('EXCHANGE_RATE_API_KEY', ''),
        'url' => 'https://v6.exchangerate-api.com/v6',
        'timeout'  => 10,
    ],
    'overpass' => [
        'url' => 'https://overpass-api.de/api/interpreter',
        'timeout' => 15,
    ],
    'nominatim' => [
        'url' => 'https://nominatim.openstreetmap.org',
        'timeout' => 10,
        'user_agent' => 'TravelPlanner/2.0',
    ],
];
