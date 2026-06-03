<?php
namespace App\Controllers;

use App\Core\Request;
use App\Auth\JWT;
use App\Models\User;
use App\Models\AuditLog;

class AuthController {
    public function register(Request $request): void {
        $data = $request->validate([
            'name' => 'required|min:3|max:255',
            'email' => 'required|email',
            'password' => 'required|min:6',
            'nationality' => 'sometimes|max:100',
        ]);

        if (User::findByEmail($data['email'])) {
            jsonResponse(['success' => false, 'error' => 'Email já registado'], 409);
        }

        $userId = User::create($data);

        AuditLog::create([
            'user_id' => $userId,
            'action' => 'REGISTER',
            'model_type' => 'User',
            'model_id' => $userId,
        ]);

        $secret = config('app.jwt_secret');
        $tokens = JWT::generateTokenPair($userId, $secret);

        jsonResponse([
            'success' => true,
            'message' => 'Conta criada com sucesso',
            'user' => ['id' => $userId, 'name' => $data['name'], 'email' => $data['email'], 'nationality' => $data['nationality'] ?? null],
            'tokens' => $tokens,
        ], 201);
    }

    public function login(Request $request): void {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::findByEmailWithPassword($data['email']);
        if (!$user || !password_verify($data['password'], $user['password'])) {
            abort(401, 'Credenciais inválidas');
        }
        unset($user['password']);

        if ($user['status'] !== 'active') {
            abort(403, 'Conta bloqueada ou suspensa');
        }

        AuditLog::create([
            'user_id' => $user['id'],
            'action' => 'LOGIN',
        ]);

        User::update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

        $secret = config('app.jwt_secret');
        $tokens = JWT::generateTokenPair($user['id'], $secret);

        unset($user['password']);
        jsonResponse([
            'success' => true,
            'user' => $user,
            'tokens' => $tokens,
        ]);
    }

    public function logout(Request $request): void {
        $user = \App\Middleware\AuthMiddleware::user();
        if ($user) {
            AuditLog::create([
                'user_id' => $user['id'],
                'action' => 'LOGOUT',
            ]);
        }
        jsonResponse(['success' => true, 'message' => 'Sessão terminada']);
    }

    public function me(Request $request): void {
        $user = \App\Middleware\AuthMiddleware::user();
        unset($user['password']);
        jsonResponse(['success' => true, 'user' => $user]);
    }

    public function updateProfile(Request $request): void {
        $userId = \App\Middleware\AuthMiddleware::id();
        $data = $request->validate([
            'name' => 'sometimes|min:3|max:255',
        ]);

        $updates = [];
        if (isset($data['name'])) $updates['name'] = $data['name'];

        if (!empty($updates)) {
            User::update($userId, $updates);
        }

        jsonResponse(['success' => true, 'message' => 'Perfil atualizado']);
    }

    public function refreshToken(Request $request): void {
        $refresh = $request->input('refresh_token');
        if (!$refresh) {
            abort(400, 'Refresh token não fornecido');
        }

        $secret = config('app.jwt_secret');
        $payload = JWT::decode($refresh, $secret);
        if (!$payload || ($payload['type'] ?? '') !== 'refresh') {
            abort(401, 'Refresh token inválido');
        }

        $user = User::find($payload['sub']);
        if (!$user || $user['status'] !== 'active') {
            abort(401, 'Utilizador não encontrado ou inativo');
        }

        $tokens = JWT::generateTokenPair($user['id'], $secret);
        jsonResponse(['success' => true, 'tokens' => $tokens]);
    }

    public function changePassword(Request $request): void {
        $userId = \App\Middleware\AuthMiddleware::id();
        $data = $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:6',
        ]);

        $user = User::findWithPassword($userId);
        if (!$user || !password_verify($data['current_password'], $user['password'])) {
            abort(401, 'Password atual incorreta');
        }
        unset($user['password']);

        User::update($userId, ['password' => password_hash($data['new_password'], PASSWORD_DEFAULT)]);

        AuditLog::create([
            'user_id' => $userId,
            'action' => 'CHANGE_PASSWORD',
        ]);

        jsonResponse(['success' => true, 'message' => 'Password alterada com sucesso']);
    }

    public function toggle2FA(Request $request): void {
        $userId = \App\Middleware\AuthMiddleware::id();
        $user = User::find($userId);

        if ($user['twofa_enabled']) {
            User::update($userId, [
                'twofa_enabled' => 0,
                'twofa_secret' => null,
            ]);
            jsonResponse(['success' => true, 'enabled' => false, 'message' => '2FA desativado']);
        } else {
            $secret = \App\Auth\JWT::generateTOTPSecret();
            User::update($userId, [
                'twofa_secret' => $secret,
                'twofa_enabled' => 1,
            ]);
            jsonResponse([
                'success' => true,
                'enabled' => true,
                'secret' => $secret,
                'qr_code_url' => 'otpauth://totp/TravelPlanner:' . $user['email'] . '?secret=' . $secret . '&issuer=TravelPlanner',
                'message' => '2FA ativado. Escaneie o codigo QR ou use a chave manual.',
            ]);
        }
    }

    public function verify2FA(Request $request): void {
        $userId = \App\Middleware\AuthMiddleware::id();
        $user = User::find($userId);

        $data = $request->validate(['code' => 'required|size:6']);
        $secret = $user['twofa_secret'];

        if (!$secret) {
            abort(400, '2FA nao configurado');
        }

        $valid = \App\Auth\JWT::verifyTOTP($secret, $data['code']);
        if (!$valid) {
            abort(401, 'Codigo 2FA invalido');
        }

        jsonResponse(['success' => true, 'message' => 'Codigo 2FA verificado']);
    }

    public function forgotPassword(Request $request): void {
        $data = $request->validate(['email' => 'required|email']);
        $user = User::findByEmail($data['email']);
        if ($user) {
            AuditLog::create([
                'user_id' => $user['id'],
                'action' => 'FORGOT_PASSWORD',
            ]);
        }
        jsonResponse(['success' => true, 'message' => 'Se o email existir, recebera instrucoes']);
    }
}
