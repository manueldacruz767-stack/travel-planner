<?php
namespace App\Models;

use App\Core\Database;

class AuditLog {
    public static function create(array $data): int {
        return Database::getInstance()->insert('audit_logs', [
            'user_id' => $data['user_id'] ?? null,
            'action' => $data['action'],
            'model_type' => $data['model_type'] ?? null,
            'model_id' => $data['model_id'] ?? null,
            'changes' => isset($data['changes']) ? json_encode($data['changes']) : null,
            'ip_address' => $data['ip_address'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'user_agent' => $data['user_agent'] ?? $_SERVER['HTTP_USER_AGENT'] ?? null,
            'status' => $data['status'] ?? 'success',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function paginate(int $page, int $limit, array $filters = []): array {
        $db = Database::getInstance();
        $where = '1=1';
        $params = [];

        if (!empty($filters['user_id'])) {
            $where .= " AND user_id = ?";
            $params[] = (int) $filters['user_id'];
        }
        if (!empty($filters['action'])) {
            $where .= " AND action = ?";
            $params[] = $filters['action'];
        }
        if (!empty($filters['start_date'])) {
            $where .= " AND created_at >= ?";
            $params[] = $filters['start_date'];
        }
        if (!empty($filters['end_date'])) {
            $where .= " AND created_at <= ?";
            $params[] = $filters['end_date'] . ' 23:59:59';
        }

        $total = $db->fetchOne("SELECT COUNT(*) as count FROM audit_logs WHERE {$where}", $params)['count'];
        $offset = ($page - 1) * $limit;

        $logs = $db->fetchAll(
            "SELECT al.*, u.name as user_name 
             FROM audit_logs al 
             LEFT JOIN users u ON al.user_id = u.id 
             WHERE {$where} 
             ORDER BY al.created_at DESC 
             LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );

        return [
            'data' => $logs,
            'total' => (int) $total,
            'page' => $page,
            'pages' => (int) ceil($total / $limit),
        ];
    }
}
