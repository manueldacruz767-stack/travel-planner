<?php
namespace App\Security;

use App\Core\Request;

class CsrfMiddleware {
    public function handle(Request $request): void {
        $method = $request->method();

        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            $token = $request->header('X-CSRF-Token') ?? $request->get('_csrf_token');

            if (!$token) {
                abort(403, 'CSRF token required');
            }

            $storedToken = $_SESSION['csrf_token'] ?? null;
            if (!$storedToken) {
                abort(403, 'CSRF session expired');
            }

            $crypto = new CryptoService();
            if (!$crypto->verifyCsrfToken($token, $storedToken)) {
                abort(403, 'Invalid CSRF token');
            }
        }
    }

    public static function generateAndStoreToken(): string {
        $crypto = new CryptoService();
        $token = $crypto->generateCsrfToken();

        if (!isset($_SESSION)) {
            session_start();
        }
        $_SESSION['csrf_token'] = $token;

        return $token;
    }

    public static function getToken(): ?string {
        return $_SESSION['csrf_token'] ?? null;
    }
}
