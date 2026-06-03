<?php
namespace App\Middleware;

use App\Core\Request;
use App\Services\CacheService;

class RateLimitMiddleware {
    public function handle(Request $request): void {
        $maxRequests = config('app.rate_limit.requests', 60);
        $window = config('app.rate_limit.window', 1) * 60;
        $ip = $request->ip();
        $key = "rate_limit:{$ip}";
        $cache = new CacheService();

        $attempts = $cache->get($key, []);
        $now = time();

        $attempts = array_filter($attempts, fn($t) => $t > ($now - $window));
        $attempts[] = $now;

        $cache->put($key, $attempts, $window / 60);

        if (count($attempts) > $maxRequests) {
            abort(429, 'Muitas requisições. Tente novamente mais tarde.');
        }

        header('X-RateLimit-Limit: ' . $maxRequests);
        header('X-RateLimit-Remaining: ' . ($maxRequests - count($attempts)));
    }
}
