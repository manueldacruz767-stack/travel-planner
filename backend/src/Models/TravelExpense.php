<?php
namespace App\Models;

use App\Core\Database;

class TravelExpense {
    public static function findByTravel(int $travelId): array {
        return Database::getInstance()->fetchAll(
            "SELECT * FROM travel_expenses WHERE travel_id = ? ORDER BY date ASC, created_at ASC",
            [$travelId]
        );
    }

    public static function getSummary(int $travelId): array {
        $rows = Database::getInstance()->fetchAll(
            "SELECT category, COUNT(*) as count, COALESCE(SUM(amount), 0) as total
             FROM travel_expenses WHERE travel_id = ?
             GROUP BY category ORDER BY total DESC",
            [$travelId]
        );
        $total = 0;
        foreach ($rows as $r) $total += $r['total'];
        return ['items' => $rows, 'total' => $total];
    }

    public static function create(array $data): int {
        return Database::getInstance()->insert('travel_expenses', [
            'travel_id' => $data['travel_id'],
            'category' => $data['category'] ?? 'other',
            'description' => $data['description'],
            'amount' => $data['amount'],
            'currency' => $data['currency'] ?? null,
            'paid' => $data['paid'] ?? false,
            'date' => $data['date'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function update(int $id, array $data): int {
        return Database::getInstance()->update('travel_expenses', $data, 'id = :id', ['id' => $id]);
    }

    public static function delete(int $id): int {
        return Database::getInstance()->delete('travel_expenses', 'id = ?', [$id]);
    }
}
