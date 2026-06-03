<?php
namespace App\Middleware;

use App\Core\Request;
use App\Services\CacheService;

class CorsMiddleware {
    public function handle(Request $request): void {
        $origins = config('app.cors.allowed_origins', ['http://localhost:4200']);
        $origin = $request->header('origin', '*');

        if (in_array('*', $origins) || in_array($origin, $origins)) {
            header("Access-Control-Allow-Origin: {$origin}");
        }
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, PATCH, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400');

        if ($request->method() === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}
