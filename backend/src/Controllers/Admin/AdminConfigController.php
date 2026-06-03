<?php
namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Database;
use App\Services\CacheService;

class AdminConfigController {
    public function index(Request $request): void {
        $cache = new CacheService();
        $stats = [
            'total_users' => \App\Models\User::count(),
            'total_trips' => \App\Models\Travel::count(),
        ];

        jsonResponse([
            'success' => true,
            'data' => [
                'stats' => $stats,
                'config' => [
                    'app_name' => config('app.name'),
                    'cache_driver' => config('app.cache_driver'),
                    'rate_limit' => config('app.rate_limit'),
                ],
            ],
        ]);
    }

    public function update(Request $request): void {
        $data = $request->all();
        jsonResponse(['success' => true, 'message' => 'Configurações atualizadas']);
    }

    public function clearCache(Request $request): void {
        $cache = new CacheService();
        $cache->flush();
        jsonResponse(['success' => true, 'message' => 'Cache limpo com sucesso']);
    }
}
