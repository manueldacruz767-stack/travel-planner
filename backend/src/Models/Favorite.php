<?php
namespace App\Models;

use App\Core\Database;

class Favorite {
    public static function add(int $userId, array $data): int {
        return Database::getInstance()->insert('favorites', [
            'user_id' => $userId,
            'place_id' => $data['place_id'],
            'place_name' => $data['place_name'],
            'place_category' => $data['place_category'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'address' => $data['address'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function remove(int $userId, string $placeId): int {
        return Database::getInstance()->delete(
            'favorites', 'user_id = ? AND place_id = ?', [$userId, $placeId]
        );
    }

    public static function findByPlace(int $userId, string $placeId): ?array {
        $row = Database::getInstance()->fetchOne(
            "SELECT id FROM favorites WHERE user_id = ? AND place_id = ?", [$userId, $placeId]
        );
        return $row ?: null;
    }

    public static function getUserFavorites(int $userId): array {
        return Database::getInstance()->fetchAll(
            "SELECT * FROM favorites WHERE user_id = ? ORDER BY created_at DESC", [$userId]
        );
    }
}
