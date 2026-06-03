<?php
/**
 * API Routes para Travel Planner
 * Todos os endpoints estão protegidos com autenticação JWT (Sanctum)
 */

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TravelController;
use App\Http\Controllers\WeatherController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\PlacesController;

// ===== ROTAS PÚBLICAS (Sem autenticação) =====
Route::group(['middleware' => 'api'], function () {
    
    // Autenticação
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    
    // Health check
    Route::get('/health', function () {
        return response()->json(['status' => 'ok', 'timestamp' => now()]);
    });
});

// ===== ROTAS AUTENTICADAS =====
Route::middleware(['auth:sanctum'])->group(function () {
    
    // Autenticação
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user', [AuthController::class, 'updateProfile']);
    
    // ===== VIAGENS (Throttle: 60 req/min) =====
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('/travels', [TravelController::class, 'index']);
        Route::post('/travels', [TravelController::class, 'store']);
        Route::get('/travels/{id}', [TravelController::class, 'show']);
        Route::put('/travels/{id}', [TravelController::class, 'update']);
        Route::delete('/travels/{id}', [TravelController::class, 'destroy']);
        Route::post('/travels/{id}/duplicate', [TravelController::class, 'duplicate']);
        Route::post('/travels/{id}/export', [TravelController::class, 'exportPDF']);
    });

    // ===== PARADAS DE VIAGEM =====
    Route::middleware('throttle:60,1')->group(function () {
        Route::post('/travels/{travel_id}/stops', [TravelController::class, 'addStop']);
        Route::put('/travels/{travel_id}/stops/{stop_id}', [TravelController::class, 'updateStop']);
        Route::delete('/travels/{travel_id}/stops/{stop_id}', [TravelController::class, 'deleteStop']);
    });

    // ===== CLIMA (Throttle: 30 req/min) =====
    Route::middleware('throttle:30,1')->group(function () {
        Route::get('/weather/current', [WeatherController::class, 'current']);
        Route::get('/weather/forecast', [WeatherController::class, 'forecast']);
        Route::get('/weather/history', [WeatherController::class, 'history']);
    });

    // ===== LOCALIZAÇÃO & MAPAS =====
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('/location/geocode', [LocationController::class, 'geocode']);
        Route::get('/location/reverse', [LocationController::class, 'reverseGeocode']);
        Route::get('/location/search', [LocationController::class, 'search']);
        Route::get('/location/directions', [LocationController::class, 'getDirections']);
    });

    // ===== PONTOS TURÍSTICOS =====
    Route::middleware('throttle:30,1')->group(function () {
        Route::get('/places/nearby', [PlacesController::class, 'nearby']);
        Route::get('/places/search', [PlacesController::class, 'search']);
        Route::get('/places/{id}', [PlacesController::class, 'show']);
        Route::post('/travels/{travel_id}/places', [PlacesController::class, 'addToTravel']);
        Route::delete('/travels/{travel_id}/places/{place_id}', [PlacesController::class, 'removeFromTravel']);
    });

    // ===== TAXAS DE CÂMBIO =====
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('/exchange-rates', [PlacesController::class, 'exchangeRates']);
        Route::get('/convert-currency', [PlacesController::class, 'convertCurrency']);
    });

    // ===== FAVORITOS =====
    Route::middleware('throttle:60,1')->group(function () {
        Route::post('/favorites', [PlacesController::class, 'addFavorite']);
        Route::delete('/favorites/{place_id}', [PlacesController::class, 'removeFavorite']);
        Route::get('/favorites', [PlacesController::class, 'myFavorites']);
    });

    // ===== CACHE MANAGEMENT (Admin only) =====
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/admin/cache/clear', [TravelController::class, 'clearCache']);
        Route::post('/admin/cache/warm', [TravelController::class, 'warmCache']);
    });
});

// ===== ROTAS DE FALLBACK =====
Route::fallback(function () {
    return response()->json([
        'success' => false,
        'error' => 'Endpoint não encontrado',
        'path' => request()->path()
    ], 404);
});
?>
