<?php
namespace App\Controllers;

use App\Core\Request;
use App\Core\Database;
use App\Auth\JWT;

class NotificationController {
    public function stream(Request $request): void {
        $token = $request->get('token');
        if (!$token) {
            abort(401, 'Token required');
        }

        $jwt = new JWT();
        $payload = $jwt->decode($token);
        if (!$payload || !isset($payload['user_id'])) {
            abort(401, 'Invalid or expired token');
        }

        $userId = (int) $payload['user_id'];
        $userRole = $payload['role'] ?? 'user';

        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        if (function_exists('apache_setenv')) {
            apache_setenv('no-gzip', '1');
        }
        ini_set('zlib.output_compression', '0');
        ini_set('implicit_flush', '1');

        $lastCheck = date('Y-m-d H:i:s', time() - 300);
        $db = Database::getInstance();

        $this->sendEvent('connected', ['message' => 'SSE connection established', 'user_id' => $userId]);

        $keepAlive = 0;

        while (true) {
            if (connection_aborted()) {
                break;
            }

            try {
                $notifications = $db->fetchAll(
                    "SELECT id, title, message, type, recipient_type, created_at
                     FROM admin_notifications
                     WHERE created_at > ?
                     AND (recipient_type = 'all' OR recipient_type = ? OR
                          (recipient_type = 'users' AND ? = 'user') OR
                          (recipient_type = 'admins' AND ? IN ('admin', 'moderator')))
                     ORDER BY created_at ASC",
                    [$lastCheck, $userRole, $userRole, $userRole]
                );

                foreach ($notifications as $notif) {
                    $this->sendEvent('notification', $notif);
                }

                if (!empty($notifications)) {
                    $lastCheck = date('Y-m-d H:i:s');
                }
            } catch (\Exception $e) {
                logger('ERROR', 'SSE query failed', ['error' => $e->getMessage()]);
            }

            $keepAlive++;
            if ($keepAlive >= 6) {
                $this->sendEvent('ping', ['time' => date('Y-m-d H:i:s')]);
                $keepAlive = 0;
            }

            echo ":\n\n";
            ob_flush();
            flush();

            sleep(5);
        }

        exit;
    }

    private function sendEvent(string $event, array $data): void {
        echo "event: {$event}\n";
        echo "data: " . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";
        ob_flush();
        flush();
    }
}
