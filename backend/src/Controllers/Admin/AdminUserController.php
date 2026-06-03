<?php
namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Models\User;
use App\Models\Travel;
use App\Models\AuditLog;
use App\Middleware\AuthMiddleware;

class AdminUserController {
    public function index(Request $request): void {
        $page = (int) $request->get('page', 1);
        $limit = (int) $request->get('limit', 20);
        $filters = [
            'search' => $request->get('search', ''),
            'status' => $request->get('status', 'all'),
            'role' => $request->get('role', 'all'),
        ];

        $result = User::paginate($page, $limit, $filters);
        jsonResponse(['success' => true] + $result);
    }

    public function show(Request $request, int $id): void {
        $user = User::find($id);
        if (!$user) abort(404, 'Utilizador não encontrado');

        $travelCount = \App\Core\Database::getInstance()->fetchOne(
            "SELECT COUNT(*) as count FROM travels WHERE user_id = ?", [$id]
        )['count'];

        unset($user['password']);
        jsonResponse([
            'success' => true,
            'user' => $user,
            'stats' => [
                'travels_count' => (int) $travelCount,
                'last_login' => $user['last_login_at'],
                'created_at' => $user['created_at'],
                'status' => $user['status'],
            ],
        ]);
    }

    public function store(Request $request): void {
        $data = $request->validate([
            'name' => 'required|min:3|max:255',
            'email' => 'required|email',
            'password' => 'required|min:6',
            'role' => 'sometimes|in:user,moderator',
        ]);

        if (User::findByEmail($data['email'])) {
            jsonResponse(['success' => false, 'error' => 'Email já registado'], 409);
        }

        $userId = User::create($data);

        AuditLog::create([
            'user_id' => AuthMiddleware::id(),
            'action' => 'CREATE_USER',
            'model_type' => 'User',
            'model_id' => $userId,
            'changes' => ['email' => $data['email'], 'role' => $data['role'] ?? 'user'],
        ]);

        $user = User::find($userId);
        jsonResponse(['success' => true, 'user' => $user, 'message' => 'Utilizador criado com sucesso'], 201);
    }

    public function activate(Request $request, int $id): void {
        $adminId = AuthMiddleware::id();
        User::update($id, ['status' => 'active', 'suspension_reason' => null]);

        AuditLog::create([
            'user_id' => $adminId,
            'action' => 'ACTIVATE_USER',
            'model_type' => 'User',
            'model_id' => $id,
        ]);

        jsonResponse(['success' => true, 'message' => 'Utilizador ativado']);
    }

    public function block(Request $request, int $id): void {
        $adminId = AuthMiddleware::id();
        User::update($id, ['status' => 'blocked']);

        AuditLog::create([
            'user_id' => $adminId,
            'action' => 'BLOCK_USER',
            'model_type' => 'User',
            'model_id' => $id,
            'changes' => ['status' => 'blocked'],
        ]);

        jsonResponse(['success' => true, 'message' => 'Utilizador bloqueado']);
    }

    public function suspend(Request $request, int $id): void {
        $adminId = AuthMiddleware::id();
        $data = $request->validate([
            'reason' => 'required|max:500',
            'days' => 'required|numeric|min:1|max:365',
        ]);

        User::update($id, [
            'status' => 'suspended',
            'suspension_reason' => $data['reason'],
        ]);

        AuditLog::create([
            'user_id' => $adminId,
            'action' => 'SUSPEND_USER',
            'model_type' => 'User',
            'model_id' => $id,
            'changes' => $data,
        ]);

        jsonResponse(['success' => true, 'message' => 'Utilizador suspenso']);
    }

    public function resetPassword(Request $request, int $id): void {
        $adminId = AuthMiddleware::id();
        $tempPassword = bin2hex(random_bytes(8));

        User::update($id, ['password' => password_hash($tempPassword, PASSWORD_DEFAULT)]);

        AuditLog::create([
            'user_id' => $adminId,
            'action' => 'RESET_PASSWORD',
            'model_type' => 'User',
            'model_id' => $id,
        ]);

        jsonResponse([
            'success' => true,
            'message' => 'Password resetada',
            'temporary_password' => $tempPassword,
        ]);
    }

    public function stats(Request $request, int $id): void {
        $user = User::find($id);
        if (!$user) abort(404, 'Utilizador não encontrado');
        unset($user['password']);

        $topDestinations = Travel::topDestinationsByUser($id);
        $budgetStats = Travel::budgetStatsByUser($id);
        $statusBreakdown = Travel::statusBreakdownByUser($id);
        $currencyBreakdown = Travel::currencyBreakdownByUser($id);
        $recentTravels = Travel::recentByUser($id);
        $monthlySpending = Travel::monthlySpendingByUser($id);
        $travelCount = Travel::countByUser($id);

        $leastVisited = Database::getInstance()->fetchAll(
            "SELECT destination, country, COUNT(*) as visits,
                    COALESCE(SUM(budget), 0) as total_budget
             FROM travels WHERE user_id = ? 
             GROUP BY destination, country 
             ORDER BY visits ASC LIMIT 3",
            [$id]
        );

        $totalStops = (int) Database::getInstance()->fetchOne(
            "SELECT COUNT(*) as count FROM travel_stops ts
             JOIN travels t ON ts.travel_id = t.id
             WHERE t.user_id = ?", [$id]
        )['count'];

        $daysByDestination = Database::getInstance()->fetchAll(
            "SELECT destination, country,
                    COUNT(*) as visits,
                    COALESCE(SUM(DATEDIFF(end_date, start_date) + 1), 0) as total_days,
                    COALESCE(SUM(budget), 0) as total_budget,
                    COALESCE(AVG(CAST(budget AS DECIMAL(10,2))), 0) as avg_budget_per_day
             FROM travels WHERE user_id = ?
             GROUP BY destination, country
             ORDER BY total_days DESC",
            [$id]
        );

        $daysByCountry = Database::getInstance()->fetchAll(
            "SELECT country,
                    COUNT(*) as visits,
                    COALESCE(SUM(DATEDIFF(end_date, start_date) + 1), 0) as total_days,
                    COALESCE(SUM(budget), 0) as total_budget
             FROM travels WHERE user_id = ? AND country != ''
             GROUP BY country
             ORDER BY total_days DESC",
            [$id]
        );

        $totalDaysOverall = (int) Database::getInstance()->fetchOne(
            "SELECT COALESCE(SUM(DATEDIFF(end_date, start_date) + 1), 0) as total_days
             FROM travels WHERE user_id = ? AND end_date IS NOT NULL AND start_date IS NOT NULL",
            [$id]
        )['total_days'];

        jsonResponse([
            'success' => true,
            'user' => $user,
            'stats' => [
                'total_travels' => $travelCount,
                'total_stops' => $totalStops,
                'total_days' => $totalDaysOverall,
                'top_destinations' => $topDestinations,
                'least_visited' => $leastVisited,
                'budget' => $budgetStats,
                'status_breakdown' => $statusBreakdown,
                'currency_breakdown' => $currencyBreakdown,
                'recent_travels' => $recentTravels,
                'monthly_spending' => $monthlySpending,
                'days_by_destination' => $daysByDestination,
                'days_by_country' => $daysByCountry,
            ],
        ]);
    }

    public function destroy(Request $request, int $id): void {
        $adminId = AuthMiddleware::id();
        $user = User::find($id);
        if (!$user) abort(404, 'Utilizador não encontrado');

        User::delete($id);

        AuditLog::create([
            'user_id' => $adminId,
            'action' => 'DELETE_USER',
            'model_type' => 'User',
            'model_id' => $id,
        ]);

        jsonResponse(['success' => true, 'message' => 'Utilizador eliminado']);
    }
}
