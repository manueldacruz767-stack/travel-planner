<?php
namespace App\Models;

use App\Core\Database;

class User {
    public static function find(int $id): ?array {
        return Database::getInstance()->fetchOne(
            "SELECT id, name, email, avatar, birth_date, gender, nationality, role, status, suspension_reason, twofa_enabled, twofa_secret, email_verified_at, last_login_at, last_login_ip, last_active_at, created_at, updated_at FROM users WHERE id = ?", [$id]
        );
    }

    public static function findWithPassword(int $id): ?array {
        return Database::getInstance()->fetchOne("SELECT * FROM users WHERE id = ?", [$id]);
    }

    public static function findByEmail(string $email): ?array {
        return Database::getInstance()->fetchOne(
            "SELECT id, name, email, avatar, birth_date, gender, nationality, role, status, suspension_reason, twofa_enabled, email_verified_at, last_login_at, last_login_ip, last_active_at, created_at, updated_at FROM users WHERE email = ?", [$email]
        );
    }

    public static function findByEmailWithPassword(string $email): ?array {
        return Database::getInstance()->fetchOne("SELECT * FROM users WHERE email = ?", [$email]);
    }

    public static function create(array $data): int {
        $db = Database::getInstance();
        $insert = [
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role' => $data['role'] ?? 'user',
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if (!empty($data['nationality'])) $insert['nationality'] = $data['nationality'];
        if (!empty($data['birth_date'])) $insert['birth_date'] = $data['birth_date'];
        if (!empty($data['gender'])) $insert['gender'] = $data['gender'];
        return $db->insert('users', $insert);
    }

    public static function update(int $id, array $data): int {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return Database::getInstance()->update('users', $data, 'id = :id', ['id' => $id]);
    }

    public static function delete(int $id): int {
        return Database::getInstance()->delete('users', 'id = ?', [$id]);
    }

    public static function paginate(int $page, int $limit, array $filters = []): array {
        $db = Database::getInstance();
        $where = '1=1';
        $params = [];

        if (!empty($filters['search'])) {
            $where .= " AND (name LIKE ? OR email LIKE ?)";
            $search = "%{$filters['search']}%";
            $params[] = $search;
            $params[] = $search;
        }
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $where .= " AND status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['role']) && $filters['role'] !== 'all') {
            $where .= " AND role = ?";
            $params[] = $filters['role'];
        }

        $total = $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE {$where}", $params)['count'];
        $offset = ($page - 1) * $limit;
        $users = $db->fetchAll(
            "SELECT id, name, email, avatar, birth_date, gender, nationality, role, status, suspension_reason, twofa_enabled, email_verified_at, last_login_at, last_login_ip, last_active_at, created_at, updated_at FROM users WHERE {$where} ORDER BY created_at DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );

        return [
            'data' => $users,
            'total' => (int) $total,
            'page' => $page,
            'pages' => (int) ceil($total / $limit),
        ];
    }

    public static function count(): int {
        return (int) Database::getInstance()->fetchOne("SELECT COUNT(*) as count FROM users")['count'];
    }

    public static function countActive(): int {
        return (int) Database::getInstance()->fetchOne("SELECT COUNT(*) as count FROM users WHERE status = 'active'")['count'];
    }

    public static function countNewSince(string $date): int {
        return (int) Database::getInstance()->fetchOne(
            "SELECT COUNT(*) as count FROM users WHERE created_at >= ?", [$date]
        )['count'];
    }

    public static function growth(int $days): array {
        $data = Database::getInstance()->fetchAll(
            "SELECT DATE(created_at) as date, COUNT(*) as count 
             FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY) 
             GROUP BY DATE(created_at) ORDER BY date",
            [$days]
        );
        return [
            'dates' => array_column($data, 'date'),
            'counts' => array_map('intval', array_column($data, 'count')),
        ];
    }
}
