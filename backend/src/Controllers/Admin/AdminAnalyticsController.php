<?php
namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Database;
use App\Models\User;
use App\Models\Travel;

class AdminAnalyticsController {
    public function dashboardMetrics(Request $request): void {
        $period = $request->get('period', '7');
        $startDate = date('Y-m-d', strtotime("-{$period} days"));

        $totalApiCalls = (int) Database::getInstance()->fetchOne(
            "SELECT COUNT(*) as count FROM audit_logs WHERE created_at >= ?", [$startDate]
        )['count'];

        $errorRate = $this->calculateErrorRate($startDate);

        jsonResponse([
            'success' => true,
            'data' => [
                'total_users' => User::count(),
                'active_users' => User::countActive(),
                'users_growth' => '+' . round((User::countNewSince($startDate) / max(User::count(), 1)) * 100, 1) . '%',
                'new_users_period' => User::countNewSince($startDate),
                'total_travels' => Travel::count(),
                'travels_growth' => '+' . round((Travel::countSince($startDate) / max(Travel::count(), 1)) * 100, 1) . '%',
                'api_calls_today' => $totalApiCalls,
                'error_rate' => $errorRate,
                'api_uptime' => 99.9,
            ],
        ]);
    }

    public function userGrowth(Request $request): void {
        $days = (int) $request->get('days', 30);
        $data = User::growth($days);
        jsonResponse(['success' => true] + $data);
    }

    public function topDestinations(Request $request): void {
        $data = Travel::topDestinations(10);
        $formatted = [];
        foreach ($data['destinations'] as $i => $dest) {
            $formatted[] = ['destination' => $dest, 'total' => (int) ($data['counts'][$i] ?? 0)];
        }
        jsonResponse(['success' => true, 'data' => $formatted]);
    }

    public function demographicsAnalytics(Request $request): void {
        $db = Database::getInstance();

        // Age group distribution of travelers
        $ageGroups = $db->fetchAll(
            "SELECT
                CASE
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 18 AND 24 THEN '18-24'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 25 AND 34 THEN '25-34'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 35 AND 44 THEN '35-44'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 45 AND 54 THEN '45-54'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) >= 55 THEN '55+'
                    ELSE 'desconhecido'
                END as age_group,
                COUNT(DISTINCT u.id) as user_count,
                COUNT(t.id) as travel_count,
                COALESCE(SUM(t.budget), 0) as total_spent,
                AVG(t.budget) as avg_budget
             FROM users u
             LEFT JOIN travels t ON u.id = t.user_id
             WHERE u.birth_date IS NOT NULL
             GROUP BY age_group
             ORDER BY FIELD(age_group, '18-24', '25-34', '35-44', '45-54', '55+', 'desconhecido')"
        );

        // Gender distribution
        $genderStats = $db->fetchAll(
            "SELECT
                COALESCE(u.gender, 'nao_informado') as gender,
                COUNT(DISTINCT u.id) as user_count,
                COUNT(t.id) as travel_count,
                COALESCE(SUM(t.budget), 0) as total_spent,
                AVG(t.budget) as avg_budget
             FROM users u
             LEFT JOIN travels t ON u.id = t.user_id
             GROUP BY gender
             ORDER BY travel_count DESC"
        );

        // Age x Destination cross-analysis
        $ageDestination = $db->fetchAll(
            "SELECT
                CASE
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 18 AND 24 THEN '18-24'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 25 AND 34 THEN '25-34'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 35 AND 44 THEN '35-44'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 45 AND 54 THEN '45-54'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) >= 55 THEN '55+'
                END as age_group,
                t.destination,
                t.country,
                COUNT(*) as visit_count,
                COALESCE(SUM(t.budget), 0) as total_spent,
                AVG(t.budget) as avg_budget
             FROM travels t
             JOIN users u ON t.user_id = u.id
             WHERE u.birth_date IS NOT NULL AND t.destination IS NOT NULL
             GROUP BY age_group, t.destination, t.country
             ORDER BY age_group, visit_count DESC"
        );

        // Age x Month analysis (which months each age group travels most)
        $ageMonth = $db->fetchAll(
            "SELECT
                CASE
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 18 AND 24 THEN '18-24'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 25 AND 34 THEN '25-34'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 35 AND 44 THEN '35-44'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 45 AND 54 THEN '45-54'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) >= 55 THEN '55+'
                END as age_group,
                MONTH(t.start_date) as month_num,
                DATE_FORMAT(t.start_date, '%M') as month_name,
                COUNT(*) as travel_count,
                COALESCE(SUM(t.budget), 0) as total_spent
             FROM travels t
             JOIN users u ON t.user_id = u.id
             WHERE u.birth_date IS NOT NULL AND t.start_date IS NOT NULL
             GROUP BY age_group, month_num, month_name
             ORDER BY age_group, month_num"
        );

        // Year-over-year travel volume
        $yearly = $db->fetchAll(
            "SELECT
                YEAR(t.start_date) as year,
                COUNT(*) as travel_count,
                COUNT(DISTINCT t.user_id) as unique_travelers,
                COALESCE(SUM(t.budget), 0) as total_spent,
                AVG(t.budget) as avg_budget
             FROM travels t
             WHERE t.start_date IS NOT NULL
             GROUP BY YEAR(t.start_date)
             ORDER BY year DESC"
        );

        // Gender x Destination
        $genderDestination = $db->fetchAll(
            "SELECT
                COALESCE(u.gender, 'nao_informado') as gender,
                t.destination,
                t.country,
                COUNT(*) as visit_count,
                COALESCE(SUM(t.budget), 0) as total_spent
             FROM travels t
             JOIN users u ON t.user_id = u.id
             WHERE t.destination IS NOT NULL
             GROUP BY gender, t.destination, t.country
             ORDER BY gender, visit_count DESC"
        );

        // Top destination by age group (for quick insights)
        $topDestByAge = [];
        foreach ($ageDestination as $row) {
            $group = $row['age_group'];
            if (!isset($topDestByAge[$group])) {
                $topDestByAge[$group] = ['destinations' => []];
            }
            if (count($topDestByAge[$group]['destinations']) < 3) {
                $topDestByAge[$group]['destinations'][] = $row;
            }
        }

        // Peak month by age group (insights)
        $peakMonthByAge = [];
        foreach ($ageMonth as $row) {
            $group = $row['age_group'];
            if (!isset($peakMonthByAge[$group])) {
                $peakMonthByAge[$group] = $row;
            } elseif ($row['travel_count'] > $peakMonthByAge[$group]['travel_count']) {
                $peakMonthByAge[$group] = $row;
            }
        }

        jsonResponse([
            'success' => true,
            'age_groups' => $ageGroups,
            'gender_stats' => $genderStats,
            'age_destination' => $ageDestination,
            'age_month' => $ageMonth,
            'yearly' => $yearly,
            'gender_destination' => $genderDestination,
            'insights' => [
                'top_destinations_by_age' => $topDestByAge,
                'peak_month_by_age' => $peakMonthByAge,
            ],
        ]);
    }

    public function countryDeepDive(Request $request): void {
        $country = $request->get('country', '');
        if (!$country) abort(400, 'Parâmetro country é obrigatório');

        $db = Database::getInstance();
        $countryLike = '%' . $country . '%';

        // Visitors per month
        $monthlyVisitors = $db->fetchAll(
            "SELECT YEAR(t.start_date) as year, MONTH(t.start_date) as month_num,
                    DATE_FORMAT(t.start_date, '%M %Y') as month_label,
                    COUNT(DISTINCT t.user_id) as unique_visitors,
                    COUNT(*) as total_visits,
                    COALESCE(SUM(DATEDIFF(t.end_date, t.start_date) + 1), 0) as total_days,
                    COALESCE(SUM(t.budget), 0) as total_spent
             FROM travels t
             WHERE t.country = ? OR t.destination LIKE ?
             GROUP BY YEAR(t.start_date), MONTH(t.start_date), month_label
             ORDER BY year DESC, month_num DESC",
            [$country, $countryLike]
        );

        // Nationality of visitors
        $nationalityStats = $db->fetchAll(
            "SELECT COALESCE(u.nationality, 'desconhecida') as nationality,
                    COUNT(DISTINCT u.id) as visitor_count,
                    COUNT(t.id) as visit_count,
                    COALESCE(SUM(DATEDIFF(t.end_date, t.start_date) + 1), 0) as total_days,
                    COALESCE(SUM(t.budget), 0) as total_spent
             FROM travels t
             JOIN users u ON t.user_id = u.id
             WHERE (t.country = ? OR t.destination LIKE ?) AND u.nationality IS NOT NULL
             GROUP BY u.nationality
             ORDER BY visitor_count DESC",
            [$country, $countryLike]
        );

        // Reason for travel
        $reasonStats = $db->fetchAll(
            "SELECT COALESCE(t.reason, 'nao_informado') as reason,
                    COUNT(*) as count,
                    COALESCE(SUM(DATEDIFF(t.end_date, t.start_date) + 1), 0) as total_days,
                    COALESCE(SUM(t.budget), 0) as total_spent
             FROM travels t
             WHERE (t.country = ? OR t.destination LIKE ?)
             GROUP BY t.reason
             ORDER BY count DESC",
            [$country, $countryLike]
        );

        // Age groups visiting
        $ageStats = $db->fetchAll(
            "SELECT
                CASE
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 18 AND 24 THEN '18-24'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 25 AND 34 THEN '25-34'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 35 AND 44 THEN '35-44'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) BETWEEN 45 AND 54 THEN '45-54'
                    WHEN TIMESTAMPDIFF(YEAR, u.birth_date, CURDATE()) >= 55 THEN '55+'
                    ELSE 'desconhecido'
                END as age_group,
                COUNT(DISTINCT u.id) as visitor_count,
                COUNT(t.id) as visit_count,
                COALESCE(SUM(DATEDIFF(t.end_date, t.start_date) + 1), 0) as total_days
             FROM travels t
             JOIN users u ON t.user_id = u.id
             WHERE (t.country = ? OR t.destination LIKE ?)
             GROUP BY age_group
             ORDER BY FIELD(age_group, '18-24', '25-34', '35-44', '45-54', '55+')",
            [$country, $countryLike]
        );

        // Gender breakdown
        $genderStats = $db->fetchAll(
            "SELECT COALESCE(u.gender, 'nao_informado') as gender,
                    COUNT(DISTINCT u.id) as visitor_count,
                    COUNT(t.id) as visit_count,
                    COALESCE(SUM(DATEDIFF(t.end_date, t.start_date) + 1), 0) as total_days
             FROM travels t
             JOIN users u ON t.user_id = u.id
             WHERE (t.country = ? OR t.destination LIKE ?)
             GROUP BY u.gender
             ORDER BY visitor_count DESC",
            [$country, $countryLike]
        );

        // Companion type
        $companionStats = $db->fetchAll(
            "SELECT COALESCE(t.companion, 'nao_informado') as companion,
                    COUNT(*) as count,
                    COALESCE(SUM(DATEDIFF(t.end_date, t.start_date) + 1), 0) as total_days
             FROM travels t
             WHERE (t.country = ? OR t.destination LIKE ?)
             GROUP BY t.companion
             ORDER BY count DESC",
            [$country, $countryLike]
        );

        // Average stay duration
        $avgStay = $db->fetchOne(
            "SELECT COUNT(*) as total_visits,
                    COUNT(DISTINCT user_id) as unique_visitors,
                    COALESCE(AVG(DATEDIFF(end_date, start_date) + 1), 0) as avg_days,
                    COALESCE(MAX(DATEDIFF(end_date, start_date) + 1), 0) as max_days,
                    COALESCE(MIN(DATEDIFF(end_date, start_date) + 1), 0) as min_days,
                    COALESCE(SUM(budget), 0) as total_spent,
                    COALESCE(AVG(budget), 0) as avg_budget
             FROM travels t
             WHERE (t.country = ? OR t.destination LIKE ?)",
            [$country, $countryLike]
        );

        // Top highlights
        $highlights = $db->fetchAll(
            "SELECT t.highlights, COUNT(*) as mention_count
             FROM travels t
             WHERE (t.country = ? OR t.destination LIKE ?) AND t.highlights IS NOT NULL AND t.highlights != ''
             GROUP BY t.highlights
             ORDER BY mention_count DESC LIMIT 10",
            [$country, $countryLike]
        );

        // Recent reviews
        $reviews = $db->fetchAll(
            "SELECT t.id as travel_id, t.destination, t.review, t.rating, t.highlights,
                    u.name as user_name, u.nationality, t.created_at
             FROM travels t
             JOIN users u ON t.user_id = u.id
             WHERE (t.country = ? OR t.destination LIKE ?) AND t.review IS NOT NULL AND t.review != ''
             ORDER BY t.created_at DESC LIMIT 20",
            [$country, $countryLike]
        );

        jsonResponse([
            'success' => true,
            'country' => $country,
            'overview' => $avgStay,
            'monthly' => $monthlyVisitors,
            'nationalities' => $nationalityStats,
            'reasons' => $reasonStats,
            'ages' => $ageStats,
            'genders' => $genderStats,
            'companions' => $companionStats,
            'highlights' => $highlights,
            'reviews' => $reviews,
        ]);
    }

    public function destinationAnalytics(Request $request): void {
        $destination = $request->get('destination', '');
        if (!$destination) abort(400, 'Parâmetro destination é obrigatório');

        $users = Database::getInstance()->fetchAll(
            "SELECT u.id, u.name, u.email, COUNT(*) as visit_count,
                    COALESCE(SUM(t.budget), 0) as total_spent,
                    MIN(t.created_at) as first_visit,
                    MAX(t.created_at) as last_visit
             FROM travels t
             JOIN users u ON t.user_id = u.id
             WHERE LOWER(t.destination) LIKE LOWER(?)
             GROUP BY u.id, u.name, u.email
             ORDER BY visit_count DESC",
            ['%' . $destination . '%']
        );

        foreach ($users as &$user) {
            $user['months'] = Database::getInstance()->fetchAll(
                "SELECT DATE_FORMAT(t.start_date, '%Y-%m') as month,
                        COUNT(*) as visit_count,
                        COALESCE(SUM(t.budget), 0) as total_spent
                 FROM travels t
                 WHERE t.user_id = ? AND LOWER(t.destination) LIKE LOWER(?)
                 GROUP BY month
                 ORDER BY month DESC",
                [$user['id'], '%' . $destination . '%']
            );
        }
        unset($user);

        $totalVisits = array_sum(array_column($users, 'visit_count'));

        jsonResponse([
            'success' => true,
            'destination' => $destination,
            'total_visits' => $totalVisits,
            'unique_users' => count($users),
            'users' => $users,
        ]);
    }

    public function apiPerformance(Request $request): void {
        $data = Database::getInstance()->fetchAll(
            "SELECT action as api_name, COUNT(*) as calls 
             FROM audit_logs 
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
             GROUP BY action 
             ORDER BY calls DESC"
        );

        jsonResponse([
            'success' => true,
            'data' => $data,
        ]);
    }

    private function calculateErrorRate(string $startDate): float {
        $total = (int) Database::getInstance()->fetchOne(
            "SELECT COUNT(*) as count FROM audit_logs WHERE created_at >= ?", [$startDate]
        )['count'];

        $errors = (int) Database::getInstance()->fetchOne(
            "SELECT COUNT(*) as count FROM audit_logs WHERE created_at >= ? AND status = 'error'", [$startDate]
        )['count'];

        return $total > 0 ? round(($errors / $total) * 100, 2) : 0;
    }
}
