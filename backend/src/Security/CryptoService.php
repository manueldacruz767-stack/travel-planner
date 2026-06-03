<?php
namespace App\Security;

class CryptoService {
    private string $key;
    private string $cipher = 'aes-256-gcm';

    public function __construct(?string $key = null) {
        $secret = $key ?? config('app.jwt_secret', '');
        $this->key = hash_hkdf('sha256', $secret, 32, 'travel-planner-encryption');
    }

    public function encrypt(string $plaintext): string {
        $iv = random_bytes(openssl_cipher_iv_length($this->cipher));
        $tag = '';

        $ciphertext = openssl_encrypt($plaintext, $this->cipher, $this->key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($ciphertext === false) {
            throw new \RuntimeException('Encryption failed: ' . openssl_error_string());
        }

        return base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt(string $encoded): ?string {
        $data = base64_decode($encoded, true);
        if ($data === false) return null;

        $ivLen = openssl_cipher_iv_length($this->cipher);
        if (strlen($data) < $ivLen + 16) return null;

        $iv = substr($data, 0, $ivLen);
        $tag = substr($data, $ivLen, 16);
        $ciphertext = substr($data, $ivLen + 16);

        $decrypted = openssl_decrypt($ciphertext, $this->cipher, $this->key, OPENSSL_RAW_DATA, $iv, $tag);

        return $decrypted === false ? null : $decrypted;
    }

    public function encryptArray(array $data): string {
        return $this->encrypt(json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    public function decryptArray(string $encoded): ?array {
        $decrypted = $this->decrypt($encoded);
        if ($decrypted === null) return null;

        $result = json_decode($decrypted, true);
        return $result === null ? null : $result;
    }

    public function hashHmac(string $data): string {
        return hash_hmac('sha256', $data, $this->key);
    }

    public function generateCsrfToken(): string {
        return bin2hex(random_bytes(32));
    }

    public function verifyCsrfToken(string $token, string $storedToken): bool {
        return hash_equals($storedToken, $token);
    }

    public function encryptForStorage(string $plaintext): string {
        return base64_encode($this->encrypt($plaintext));
    }

    public function decryptFromStorage(string $encoded): ?string {
        $decoded = base64_decode($encoded, true);
        if ($decoded === false || strlen($decoded) < 32) return null;
        return $this->decrypt($decoded);
    }
}
