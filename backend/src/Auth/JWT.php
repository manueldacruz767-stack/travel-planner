<?php
namespace App\Auth;

class JWT {
    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    public static function encode(array $payload, string $secret): string {
        $header = self::base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payload['iat'] = $payload['iat'] ?? time();
        $payload['exp'] = $payload['exp'] ?? time() + config('app.jwt_expiration', 86400);
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));
        $signature = self::base64UrlEncode(
            hash_hmac('sha256', "{$header}.{$payloadEncoded}", $secret, true)
        );
        return "{$header}.{$payloadEncoded}.{$signature}";
    }

    public static function decode(string $token, string $secret): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;

        [$header, $payload, $signature] = $parts;
        $expectedSignature = self::base64UrlEncode(
            hash_hmac('sha256', "{$header}.{$payload}", $secret, true)
        );

        if (!hash_equals($expectedSignature, $signature)) return null;

        $data = json_decode(self::base64UrlDecode($payload), true);
        if (!$data || !isset($data['exp']) || $data['exp'] < time()) return null;

        return $data;
    }

    public static function generateTokenPair(int $userId, string $secret): array {
        $accessToken = self::encode([
            'sub' => $userId,
            'type' => 'access',
        ], $secret);

        $refreshToken = self::encode([
            'sub' => $userId,
            'type' => 'refresh',
            'exp' => time() + 604800,
        ], $secret);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in' => config('app.jwt_expiration', 86400),
        ];
    }

    public static function generateTOTPSecret(): string {
        $bytes = random_bytes(20);
        return self::base64UrlEncode($bytes);
    }

    public static function verifyTOTP(string $secret, string $code): bool {
        $timeSlice = floor(time() / 30);
        for ($i = -1; $i <= 1; $i++) {
            $expected = self::generateTOTP($secret, $timeSlice + $i);
            if (hash_equals($expected, $code)) return true;
        }
        return false;
    }

    public static function generateTOTP(string $secret, int $timeSlice): string {
        $secret = self::base64UrlDecode($secret);
        $counter = pack('N*', 0) . pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $counter, $secret, true);
        $offset = ord($hash[19]) & 0xf;
        $value = (
            ((ord($hash[$offset]) & 0x7f) << 24) |
            ((ord($hash[$offset + 1]) & 0xff) << 16) |
            ((ord($hash[$offset + 2]) & 0xff) << 8) |
            (ord($hash[$offset + 3]) & 0xff)
        ) % 1000000;
        return str_pad((string) $value, 6, '0', STR_PAD_LEFT);
    }
}
