<?php
namespace App\Models;

use App\Core\Database;

class Travel {
    public static function find(int $id): ?array {
        return Database::getInstance()->fetchOne("SELECT * FROM travels WHERE id = ?", [$id]);
    }

    public static function findByUser(int $userId): array {
        return Database::getInstance()->fetchAll(
            "SELECT * FROM travels WHERE user_id = ? ORDER BY created_at DESC", [$userId]
        );
    }

    public static function create(array $data): int {
        $insert = [
            'user_id' => $data['user_id'],
            'destination' => $data['destination'],
            'country' => $data['country'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'budget' => $data['budget'],
            'currency' => $data['currency'],
            'status' => 'planned',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if (!empty($data['reason'])) $insert['reason'] = $data['reason'];
        if (!empty($data['rating'])) $insert['rating'] = (int) $data['rating'];
        if (!empty($data['review'])) $insert['review'] = $data['review'];
        if (!empty($data['highlights'])) $insert['highlights'] = $data['highlights'];
        if (!empty($data['companion'])) $insert['companion'] = $data['companion'];
        return Database::getInstance()->insert('travels', $insert);
    }

    public static function update(int $id, array $data): int {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return Database::getInstance()->update('travels', $data, 'id = :id', ['id' => $id]);
    }

    public static function delete(int $id): int {
        return Database::getInstance()->delete('travels', 'id = ?', [$id]);
    }

    public static function count(): int {
        return (int) Database::getInstance()->fetchOne("SELECT COUNT(*) as count FROM travels")['count'];
    }

    public static function countSince(string $date): int {
        return (int) Database::getInstance()->fetchOne(
            "SELECT COUNT(*) as count FROM travels WHERE created_at >= ?", [$date]
        )['count'];
    }

    public static function topDestinations(int $limit = 10): array {
        $data = Database::getInstance()->fetchAll(
            "SELECT destination, COUNT(*) as count FROM travels 
             GROUP BY destination ORDER BY count DESC LIMIT ?", [$limit]
        );
        return [
            'destinations' => array_column($data, 'destination'),
            'counts' => array_map('intval', array_column($data, 'count')),
        ];
    }

    public static function countByUser(int $userId): int {
        return (int) Database::getInstance()->fetchOne(
            "SELECT COUNT(*) as count FROM travels WHERE user_id = ?", [$userId]
        )['count'];
    }

    public static function topDestinationsByUser(int $userId, int $limit = 5): array {
        return Database::getInstance()->fetchAll(
            "SELECT destination, country, COUNT(*) as visits, 
                    SUM(budget) as total_budget,
                    MAX(created_at) as last_visit
             FROM travels WHERE user_id = ? 
             GROUP BY destination, country 
             ORDER BY visits DESC LIMIT ?", 
            [$userId, $limit]
        );
    }

    public static function budgetStatsByUser(int $userId): array {
        $data = Database::getInstance()->fetchOne(
            "SELECT COUNT(*) as total_travels,
                    COALESCE(SUM(budget), 0) as total_budget,
                    COALESCE(AVG(CAST(budget AS DECIMAL(10,2))), 0) as avg_budget,
                    COALESCE(MIN(budget), 0) as min_budget,
                    COALESCE(MAX(budget), 0) as max_budget
             FROM travels WHERE user_id = ?", 
            [$userId]
        );
        return [
            'total_travels' => (int) ($data['total_travels'] ?? 0),
            'total_budget' => round((float) ($data['total_budget'] ?? 0), 2),
            'avg_budget' => round((float) ($data['avg_budget'] ?? 0), 2),
            'min_budget' => round((float) ($data['min_budget'] ?? 0), 2),
            'max_budget' => round((float) ($data['max_budget'] ?? 0), 2),
        ];
    }

    public static function statusBreakdownByUser(int $userId): array {
        return Database::getInstance()->fetchAll(
            "SELECT status, COUNT(*) as count, COALESCE(SUM(budget), 0) as total_budget
             FROM travels WHERE user_id = ? 
             GROUP BY status ORDER BY count DESC", 
            [$userId]
        );
    }

    public static function currencyBreakdownByUser(int $userId): array {
        return Database::getInstance()->fetchAll(
            "SELECT currency, COUNT(*) as count, COALESCE(SUM(budget), 0) as total_budget
             FROM travels WHERE user_id = ? 
             GROUP BY currency ORDER BY count DESC", 
            [$userId]
        );
    }

    public static function recentByUser(int $userId, int $limit = 5): array {
        return Database::getInstance()->fetchAll(
            "SELECT id, destination, country, start_date, end_date, budget, currency, status, created_at
             FROM travels WHERE user_id = ? 
             ORDER BY created_at DESC LIMIT ?", 
            [$userId, $limit]
        );
    }

    public static function monthlySpendingByUser(int $userId, int $months = 12): array {
        return Database::getInstance()->fetchAll(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') as month,
                    COUNT(*) as travel_count,
                    COALESCE(SUM(budget), 0) as total_budget
             FROM travels WHERE user_id = ? 
             AND created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY month DESC", 
            [$userId, $months]
        );
    }

    public static function upcomingByUser(int $userId, int $limit = 5): array {
        return Database::getInstance()->fetchAll(
            "SELECT id, destination, country, start_date, end_date, budget, currency, status
             FROM travels WHERE user_id = ? AND start_date >= CURDATE()
             ORDER BY start_date ASC LIMIT ?",
            [$userId, $limit]
        );
    }

    public static function totalDaysByUser(int $userId): int {
        $row = Database::getInstance()->fetch(
            "SELECT COALESCE(SUM(DATEDIFF(end_date, start_date) + 1), 0) as total
             FROM travels WHERE user_id = ?", [$userId]
        );
        return $row ? (int)$row['total'] : 0;
    }

    public static function addStop(int $travelId, array $data): int {
        return Database::getInstance()->insert('travel_stops', [
            'travel_id' => $travelId,
            'name' => $data['name'],
            'address' => $data['address'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'order' => $data['order'] ?? 0,
            'notes' => $data['notes'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function getStops(int $travelId): array {
        return Database::getInstance()->fetchAll(
            "SELECT * FROM travel_stops WHERE travel_id = ? ORDER BY `order`", [$travelId]
        );
    }

    public static function updateStop(int $stopId, array $data): int {
        return Database::getInstance()->update('travel_stops', $data, 'id = :id', ['id' => $stopId]);
    }

    public static function deleteStop(int $stopId): int {
        return Database::getInstance()->delete('travel_stops', 'id = ?', [$stopId]);
    }
}
