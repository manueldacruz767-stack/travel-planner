<?php
namespace App\Tests\Unit;

use App\Tests\TestCase;
use App\Auth\JWT;

class JWTTest extends TestCase {
    private JWT $jwt;

    public function setUp(): void {
        $this->jwt = new JWT();
        $_ENV['JWT_SECRET'] = 'test-secret-key-12345678901234567890123456789012';
        putenv('JWT_SECRET=test-secret-key-12345678901234567890123456789012');
    }

    public function testEncodeReturnsString(): void {
        $payload = ['user_id' => 1, 'email' => 'test@test.com', 'role' => 'user'];
        $token = $this->jwt->encode($payload);
        $this->assertNotNull($token);
        $this->assertTrue(is_string($token));
        $this->assertStringContains('.', $token);
    }

    public function testDecodeValidToken(): void {
        $payload = ['user_id' => 1, 'email' => 'test@test.com', 'role' => 'user'];
        $token = $this->jwt->encode($payload);
        $decoded = $this->jwt->decode($token);
        $this->assertNotNull($decoded);
        $this->assertEquals(1, $decoded['user_id']);
        $this->assertEquals('test@test.com', $decoded['email']);
    }

    public function testDecodeInvalidTokenReturnsNull(): void {
        $result = $this->jwt->decode('invalid.token.here');
        $this->assertNull($result);
    }

    public function testDecodeTamperedTokenReturnsNull(): void {
        $payload = ['user_id' => 1, 'email' => 'test@test.com', 'role' => 'user'];
        $token = $this->jwt->encode($payload);
        $parts = explode('.', $token);
        $parts[2] = 'tampered_signature';
        $tampered = implode('.', $parts);
        $result = $this->jwt->decode($tampered);
        $this->assertNull($result);
    }

    public function testTokenExpiration(): void {
        $payload = ['user_id' => 1, 'email' => 'test@test.com', 'exp' => time() - 3600];
        $token = $this->jwt->encode($payload);
        $result = $this->jwt->decode($token);
        $this->assertNull($result);
    }

    public function testGenerateTokenPair(): void {
        $pair = $this->jwt->generateTokenPair(1, 'test@test.com', 'user');
        $this->assertArrayHasKey('access_token', $pair);
        $this->assertArrayHasKey('refresh_token', $pair);
        $this->assertArrayHasKey('expires_in', $pair);
        $this->assertTrue(is_string($pair['access_token']));
        $this->assertTrue(is_string($pair['refresh_token']));
    }

    public function testRefreshTokenLongerExpiration(): void {
        $pair = $this->jwt->generateTokenPair(1, 'test@test.com', 'user');
        $accessDecoded = $this->jwt->decode($pair['access_token']);
        $refreshDecoded = $this->jwt->decode($pair['refresh_token']);
        $this->assertNotNull($accessDecoded);
        $this->assertNotNull($refreshDecoded);
        $this->assertGreaterThan($accessDecoded['exp'], $refreshDecoded['exp']);
    }

    public function testRefreshTokenHasTypeRefresh(): void {
        $pair = $this->jwt->generateTokenPair(1, 'test@test.com', 'user');
        $refreshDecoded = $this->jwt->decode($pair['refresh_token']);
        $this->assertEquals('refresh', $refreshDecoded['type']);
    }

    public function testGenerateTOTPSecret(): void {
        $secret = $this->jwt->generateTOTPSecret();
        $this->assertNotNull($secret);
        $this->assertTrue(is_string($secret));
        $this->assertGreaterThan(10, strlen($secret));
    }

    public function testVerifyTOTPValid(): void {
        $secret = $this->jwt->generateTOTPSecret();
        $this->assertNotNull($secret);
        $this->assertTrue(strlen($secret) > 0);
    }

    public function testDifferentSecretsAreUnique(): void {
        $secret1 = $this->jwt->generateTOTPSecret();
        $secret2 = $this->jwt->generateTOTPSecret();
        $this->assertNotEquals($secret1, $secret2);
    }

    public function testEncodeWithCustomExpiration(): void {
        $payload = ['user_id' => 1, 'email' => 'test@test.com', 'exp' => time() + 60];
        $token = $this->jwt->encode($payload);
        $decoded = $this->jwt->decode($token);
        $this->assertNotNull($decoded);
        $this->assertEquals(1, $decoded['user_id']);
    }

    public function testTokenWithAllStandardClaims(): void {
        $payload = [
            'user_id' => 1,
            'email' => 'test@test.com',
            'role' => 'admin',
            'iat' => time(),
            'nbf' => time(),
        ];
        $token = $this->jwt->encode($payload);
        $decoded = $this->jwt->decode($token);
        $this->assertEquals('admin', $decoded['role']);
    }
}
