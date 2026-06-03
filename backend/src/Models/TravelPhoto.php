<?php
namespace App\Models;

use App\Core\Database;

class TravelPhoto {
    public static function findByTravel(int $travelId): array {
        return Database::getInstance()->fetchAll(
            "SELECT * FROM travel_photos WHERE travel_id = ? ORDER BY created_at ASC",
            [$travelId]
        );
    }

    public static function create(array $data): int {
        return Database::getInstance()->insert('travel_photos', [
            'travel_id' => $data['travel_id'],
            'caption' => $data['caption'] ?? null,
            'url' => $data['url'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function delete(int $id): int {
        return Database::getInstance()->delete('travel_photos', 'id = ?', [$id]);
    }
}
