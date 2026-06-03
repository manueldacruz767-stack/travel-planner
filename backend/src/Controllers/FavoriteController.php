<?php
namespace App\Controllers;

use App\Core\Request;
use App\Middleware\AuthMiddleware;
use App\Models\Favorite;

class FavoriteController {
    public function index(Request $request): void {
        $userId = AuthMiddleware::id();
        $favorites = Favorite::getUserFavorites($userId);
        jsonResponse(['success' => true, 'favorites' => $favorites]);
    }

    public function toggle(Request $request): void {
        $userId = AuthMiddleware::id();
        $data = $request->validate([
            'place_id' => 'required|max:255',
            'place_name' => 'required|max:255',
            'place_category' => 'max:100',
            'latitude' => 'numeric',
            'longitude' => 'numeric',
            'address' => 'max:500',
        ]);

        $existing = Favorite::findByPlace($userId, $data['place_id']);

        if ($existing) {
            Favorite::remove($userId, $data['place_id']);
            jsonResponse(['success' => true, 'action' => 'removed']);
        } else {
            Favorite::add($userId, $data);
            jsonResponse(['success' => true, 'action' => 'added']);
        }
    }
}
