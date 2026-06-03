<?php
namespace App\Tests\Unit;

use App\Tests\TestCase;
use App\Auth\JWT;

class AuthTest extends TestCase {
    private string $secret;

    public function setUp(): void {
        $this->secret = 'test-secret-key-for-auth-tests-only-1234567890';
        $_ENV['JWT_SECRET'] = $this->secret;
        putenv('JWT_SECRET=' . $this->secret);
    }

    public function testGenerateTokenPairReturnsAccessAndRefresh(): void {
        $pair = JWT::generateTokenPair(42, $this->secret);
        $this->assertArrayHasKey('access_token', $pair);
        $this->assertArrayHasKey('refresh_token', $pair);
        $this->assertArrayHasKey('expires_in', $pair);
    }

    public function testAccessTokenContainsUserId(): void {
        $pair = JWT::generateTokenPair(42, $this->secret);
        $decoded = JWT::decode($pair['access_token'], $this->secret);
        $this->assertNotNull($decoded);
        $this->assertEquals(42, $decoded['sub']);
    }

    public function testAccessTokenHasCorrectType(): void {
        $pair = JWT::generateTokenPair(1, $this->secret);
        $decoded = JWT::decode($pair['access_token'], $this->secret);
        $this->assertEquals('access', $decoded['type']);
    }

    public function testRefreshTokenHasCorrectType(): void {
        $pair = JWT::generateTokenPair(1, $this->secret);
        $decoded = JWT::decode($pair['refresh_token'], $this->secret);
        $this->assertEquals('refresh', $decoded['type']);
    }

    public function testRefreshTokenExpiresLaterThanAccess(): void {
        $pair = JWT::generateTokenPair(1, $this->secret);
        $access = JWT::decode($pair['access_token'], $this->secret);
        $refresh = JWT::decode($pair['refresh_token'], $this->secret);
        $this->assertGreaterThan($access['exp'], $refresh['exp']);
    }

    public function testTokenExpiresInFuture(): void {
        $pair = JWT::generateTokenPair(1, $this->secret);
        $decoded = JWT::decode($pair['access_token'], $this->secret);
        $this->assertNotNull($decoded);
        $this->assertGreaterThan(time(), $decoded['exp']);
    }

    public function testTokenHasIssuedAt(): void {
        $pair = JWT::generateTokenPair(1, $this->secret);
        $decoded = JWT::decode($pair['access_token'], $this->secret);
        $this->assertArrayHasKey('iat', $decoded);
    }

    public function testInvalidTokenReturnsNull(): void {
        $decoded = JWT::decode('invalid.token.here', $this->secret);
        $this->assertNull($decoded);
    }

    public function testTamperedTokenReturnsNull(): void {
        $pair = JWT::generateTokenPair(1, $this->secret);
        $parts = explode('.', $pair['access_token']);
        $tampered = $parts[0] . '.' . $parts[1] . '.invalidsignature';
        $decoded = JWT::decode($tampered, $this->secret);
        $this->assertNull($decoded);
    }

    public function testTokenGeneratedWithDifferentSecretFails(): void {
        $pair = JWT::generateTokenPair(1, $this->secret);
        $decoded = JWT::decode($pair['access_token'], 'different-secret');
        $this->assertNull($decoded);
    }

    public function testTOTPSecretGenerationReturnsString(): void {
        $secret = JWT::generateTOTPSecret();
        $this->assertNotEmpty($secret);
    }

    public function testTOTPCodeIsSixDigits(): void {
        $secret = JWT::generateTOTPSecret();
        $timeSlice = floor(time() / 30);
        // Access private generateTOTP via reflection
        $ref = new \ReflectionMethod(JWT::class, 'generateTOTP');
        $ref->setAccessible(true);
        $code = $ref->invoke(null, $secret, $timeSlice);
        $this->assertTrue(strlen($code) === 6 && ctype_digit($code));
    }
}
