<?php
namespace App\Controllers\Admin;

use App\Core\Request;
use App\Models\AuditLog;

class AdminLogController {
    public function index(Request $request): void {
        $page = (int) $request->get('page', 1);
        $limit = (int) $request->get('limit', 50);
        $filters = [
            'user_id' => $request->get('user_id'),
            'action' => $request->get('action'),
            'start_date' => $request->get('start_date'),
            'end_date' => $request->get('end_date'),
        ];

        $result = AuditLog::paginate($page, $limit, $filters);
        jsonResponse(['success' => true] + $result);
    }

    public function show(Request $request, int $id): void {
        $log = \App\Core\Database::getInstance()->fetchOne(
            "SELECT al.*, u.name as user_name 
             FROM audit_logs al 
             LEFT JOIN users u ON al.user_id = u.id 
             WHERE al.id = ?", [$id]
        );
        if (!$log) abort(404, 'Log não encontrado');
        jsonResponse(['success' => true, 'log' => $log]);
    }
}
