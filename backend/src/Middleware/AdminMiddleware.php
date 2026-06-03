<?php
namespace App\Middleware;

use App\Core\Request;

class AdminMiddleware {
    public function handle(Request $request): void {
        $user = AuthMiddleware::user();
        if (!$user) {
            abort(401, 'Não autenticado');
        }
        if (!in_array($user['role'], ['super_admin', 'admin', 'manager', 'moderator'])) {
            abort(403, 'Acesso restrito a administradores');
        }
    }
}
