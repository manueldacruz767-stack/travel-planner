<?php
namespace App\Models;

use App\Core\Database;

class AdminNotification {
    public static function create(array $data): int {
        return Database::getInstance()->insert('admin_notifications', [
            'user_id' => $data['user_id'] ?? null,
            'title' => $data['title'],
            'message' => $data['message'],
            'type' => $data['type'] ?? 'email',
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function paginate(int $page, int $limit): array {
        $db = Database::getInstance();
        $total = $db->fetchOne("SELECT COUNT(*) as count FROM admin_notifications")['count'];
        $offset = ($page - 1) * $limit;

        $notifications = $db->fetchAll(
            "SELECT n.*, u.name as user_name 
             FROM admin_notifications n 
             LEFT JOIN users u ON n.user_id = u.id 
             ORDER BY n.created_at DESC LIMIT ? OFFSET ?",
            [$limit, $offset]
        );

        return [
            'data' => $notifications,
            'total' => (int) $total,
            'page' => $page,
            'pages' => (int) ceil($total / $limit),
        ];
    }
}
