<?php
namespace App\Middleware;

use App\Core\Request;
use App\Auth\JWT;
use App\Models\User;

class AuthMiddleware {
    private static ?array $currentUser = null;

    public function handle(Request $request): void {
        $token = $request->bearerToken();
        if (!$token) {
            abort(401, 'Token de autenticação não fornecido');
        }

        $secret = config('app.jwt_secret');
        if (!$secret) {
            abort(500, 'JWT secret não configurado');
        }

        $payload = JWT::decode($token, $secret);
        if (!$payload) {
            abort(401, 'Token inválido ou expirado');
        }

        $user = User::find($payload['sub']);
        if (!$user) {
            abort(401, 'Utilizador não encontrado');
        }

        if ($user['status'] !== 'active') {
            abort(403, 'Conta bloqueada ou suspensa');
        }

        self::$currentUser = $user;
    }

    public static function user(): ?array {
        return self::$currentUser;
    }

    public static function id(): ?int {
        return self::$currentUser['id'] ?? null;
    }
}
