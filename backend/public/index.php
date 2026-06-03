<?php
/**
 * Front Controller - Travel Planning System v2.0
 */

define('BASE_PATH', dirname(__DIR__));
define('CONFIG_PATH', BASE_PATH . '/config');
define('SRC_PATH', BASE_PATH . '/src');
define('STORAGE_PATH', BASE_PATH . '/storage');

// Error handler
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return;
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function ($e) {
    http_response_code(500);
    header('Content-Type: application/json');
    $response = [
        'success' => false,
        'error' => 'Erro interno do servidor',
    ];
    if (config('app.debug', false)) {
        $response['debug'] = [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ];
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    error_log("[TravelPlanner] {$e->getMessage()} in {$e->getFile()}:{$e->getLine()}");
    exit;
});

require SRC_PATH . '/Core/Autoloader.php';
require SRC_PATH . '/helpers.php';

// Load environment (env vars from Docker/system take precedence)
if (file_exists(BASE_PATH . '/.env')) {
    $dotenv = parse_ini_file(BASE_PATH . '/.env');
    if (is_array($dotenv)) {
        foreach ($dotenv as $key => $value) {
            if (getenv($key) === false) {
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
    }
}

// Security headers
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Permissions-Policy: camera=(), microphone=(), geolocation=(self '${_SERVER['HTTP_HOST']}')");

if (config('app.env') === 'production') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
}

$cspNonce = bin2hex(random_bytes(16));
$cspRules = [
    "default-src 'self'",
    "script-src 'self' 'nonce-{$cspNonce}'",
    "style-src 'self' 'unsafe-inline'",
    "img-src 'self' data: https://*.openstreetmap.org https://maps.wikimedia.org",
    "font-src 'self'",
    "connect-src 'self' http://localhost:8000",
    "frame-ancestors 'none'",
    "base-uri 'self'",
    "form-action 'self'",
];
header('Content-Security-Policy: ' . implode('; ', $cspRules));

use App\Core\Router;
use App\Core\Request;
use App\Middleware\CorsMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\AdminMiddleware;
use App\Middleware\RateLimitMiddleware;

$router = new Router();

$router->addGlobalMiddleware(CorsMiddleware::class);
$router->addGlobalMiddleware(RateLimitMiddleware::class);

// Auth
$router->post('/api/v1/register', 'AuthController@register');
$router->post('/api/v1/login', 'AuthController@login');
$router->post('/api/v1/logout', 'AuthController@logout');
$router->post('/api/v1/refresh', 'AuthController@refreshToken');
$router->post('/api/v1/forgot-password', 'AuthController@forgotPassword');
$router->get('/api/v1/me', 'AuthController@me');

$router->group(['middleware' => [AuthMiddleware::class]], function (Router $r) {
    $r->put('/api/v1/me', 'AuthController@updateProfile');
    $r->post('/api/v1/change-password', 'AuthController@changePassword');
    $r->post('/api/v1/2fa/toggle', 'AuthController@toggle2FA');
    $r->post('/api/v1/2fa/verify', 'AuthController@verify2FA');

    $r->get('/api/v1/travels', 'TravelController@index');
    $r->get('/api/v1/travels/top-destinations', 'TravelController@topDestinations');
    $r->get('/api/v1/travels/upcoming', 'TravelController@upcoming');
    $r->post('/api/v1/travels', 'TravelController@store');
    $r->get('/api/v1/travels/{id}', 'TravelController@show');
    $r->put('/api/v1/travels/{id}', 'TravelController@update');
    $r->delete('/api/v1/travels/{id}', 'TravelController@destroy');
    $r->post('/api/v1/travels/{id}/duplicate', 'TravelController@duplicate');
    $r->post('/api/v1/travels/{id}/stops', 'TravelController@addStop');
    $r->put('/api/v1/travels/{id}/stops/{stopId}', 'TravelController@updateStop');
    $r->delete('/api/v1/travels/{id}/stops/{stopId}', 'TravelController@deleteStop');

    // Itinerary
    $r->get('/api/v1/travels/{id}/itinerary', 'TravelController@getItinerary');
    $r->post('/api/v1/travels/{id}/itinerary', 'TravelController@addItineraryItem');
    $r->put('/api/v1/travels/{id}/itinerary/{itemId}', 'TravelController@updateItineraryItem');
    $r->delete('/api/v1/travels/{id}/itinerary/{itemId}', 'TravelController@deleteItineraryItem');

    // Expenses
    $r->get('/api/v1/travels/{id}/expenses', 'TravelController@getExpenses');
    $r->post('/api/v1/travels/{id}/expenses', 'TravelController@addExpense');
    $r->put('/api/v1/travels/{id}/expenses/{expenseId}', 'TravelController@updateExpense');
    $r->delete('/api/v1/travels/{id}/expenses/{expenseId}', 'TravelController@deleteExpense');

    // Photos
    $r->get('/api/v1/travels/{id}/photos', 'TravelController@getPhotos');
    $r->post('/api/v1/travels/{id}/photos', 'TravelController@addPhoto');
    $r->delete('/api/v1/travels/{id}/photos/{photoId}', 'TravelController@deletePhoto');

    $r->get('/api/v1/weather/current', 'WeatherController@current');
    $r->get('/api/v1/weather/forecast', 'WeatherController@forecast');

    $r->get('/api/v1/geocode', 'LocationController@geocode');
    $r->get('/api/v1/reverse-geocode', 'LocationController@reverseGeocode');
    $r->get('/api/v1/places/search', 'PlacesController@search');
    $r->get('/api/v1/places/{id}', 'PlacesController@details');

    $r->get('/api/v1/exchange/rates', 'ExchangeController@rates');
    $r->get('/api/v1/exchange/convert', 'ExchangeController@convert');

    $r->post('/api/v1/favorites', 'FavoriteController@toggle');
    $r->get('/api/v1/favorites', 'FavoriteController@index');

    $r->get('/api/v1/promotions', 'PromotionController@forUser');

    // Admin
    $r->group(['middleware' => [AdminMiddleware::class]], function (Router $r) {
        $r->get('/api/v1/admin/users', 'Admin\\AdminUserController@index');
        $r->post('/api/v1/admin/users', 'Admin\\AdminUserController@store');
        $r->get('/api/v1/admin/users/{id}', 'Admin\\AdminUserController@show');
        $r->get('/api/v1/admin/users/{id}/stats', 'Admin\\AdminUserController@stats');
        $r->post('/api/v1/admin/users/{id}/activate', 'Admin\\AdminUserController@activate');
        $r->post('/api/v1/admin/users/{id}/block', 'Admin\\AdminUserController@block');
        $r->post('/api/v1/admin/users/{id}/suspend', 'Admin\\AdminUserController@suspend');
        $r->post('/api/v1/admin/users/{id}/reset-password', 'Admin\\AdminUserController@resetPassword');
        $r->delete('/api/v1/admin/users/{id}', 'Admin\\AdminUserController@destroy');

        $r->get('/api/v1/admin/analytics/dashboard', 'Admin\\AdminAnalyticsController@dashboardMetrics');
        $r->get('/api/v1/admin/analytics/users', 'Admin\\AdminAnalyticsController@userGrowth');
        $r->get('/api/v1/admin/analytics/destinations', 'Admin\\AdminAnalyticsController@topDestinations');
        $r->get('/api/v1/admin/analytics/destination', 'Admin\\AdminAnalyticsController@destinationAnalytics');
        $r->get('/api/v1/admin/analytics/country-deep-dive', 'Admin\\AdminAnalyticsController@countryDeepDive');
        $r->get('/api/v1/admin/analytics/api', 'Admin\\AdminAnalyticsController@apiPerformance');
        $r->get('/api/v1/admin/analytics/demographics', 'Admin\\AdminAnalyticsController@demographicsAnalytics');

        $r->get('/api/v1/admin/logs', 'Admin\\AdminLogController@index');
        $r->get('/api/v1/admin/logs/{id}', 'Admin\\AdminLogController@show');

        $r->post('/api/v1/admin/notifications/send', 'Admin\\AdminNotificationController@send');
        $r->get('/api/v1/admin/notifications/history', 'Admin\\AdminNotificationController@history');

        $r->get('/api/v1/admin/config', 'Admin\\AdminConfigController@index');
        $r->put('/api/v1/admin/config', 'Admin\\AdminConfigController@update');
        $r->post('/api/v1/admin/cache/clear', 'Admin\\AdminConfigController@clearCache');
    });
});

// SSE (auth via query param token, no middleware)
$router->get('/api/v1/notifications/stream', 'NotificationController@stream');

// CSRF token endpoint
// Health check (público)
$router->get('/api/v1/health', function (Request $r) {
    jsonResponse([
        'success' => true,
        'status' => 'healthy',
        'timestamp' => date('c'),
        'php_version' => PHP_VERSION,
        'uptime' => function_exists('exec') ? exec('uptime -s 2>/dev/null') ?? 'N/A' : 'N/A',
    ]);
});

$router->get('/api/v1/csrf-token', function (Request $r) {
    $token = \App\Security\CsrfMiddleware::generateAndStoreToken();
    jsonResponse(['success' => true, 'csrf_token' => $token]);
});

$router->dispatch(new Request());
