<?php
namespace App\Models;

use App\Core\Database;

class ItineraryItem {
    public static function findByTravel(int $travelId): array {
        return Database::getInstance()->fetchAll(
            "SELECT * FROM itinerary_items WHERE travel_id = ? ORDER BY day_number ASC, start_time ASC",
            [$travelId]
        );
    }

    public static function create(array $data): int {
        return Database::getInstance()->insert('itinerary_items', [
            'travel_id' => $data['travel_id'],
            'day_number' => $data['day_number'],
            'date' => $data['date'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'location' => $data['location'] ?? null,
            'category' => $data['category'] ?? 'activity',
            'budget' => $data['budget'] ?? 0,
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function update(int $id, array $data): int {
        return Database::getInstance()->update('itinerary_items', $data, 'id = :id', ['id' => $id]);
    }

    public static function delete(int $id): int {
        return Database::getInstance()->delete('itinerary_items', 'id = ?', [$id]);
    }

    public static function deleteByTravel(int $travelId): int {
        return Database::getInstance()->delete('itinerary_items', 'travel_id = ?', [$travelId]);
    }
}
