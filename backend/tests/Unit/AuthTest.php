<?php
namespace App\Tests\Unit;

use App\Tests\TestCase;
use App\Auth\JWT;

class AuthTest extends TestCase {
    private JWT $jwt;

    public function setUp(): void {
        $this->jwt = new JWT();
        $_ENV['JWT_SECRET'] = 'test-secret-key-for-auth-tests-only-1234567890';
        putenv('JWT_SECRET=test-secret-key-for-auth-tests-only-1234567890');
    }

    public function testLoginTokenContainsUserId(): void {
        $pair = $this->jwt->generateTokenPair(42, 'maria@test.com', 'user');
        $decoded = $this->jwt->decode($pair['access_token']);
        $this->assertEquals(42, $decoded['user_id']);
    }

    public function testLoginTokenContainsEmail(): void {
        $pair = $this->jwt->generateTokenPair(1, 'admin@travelplanner.com', 'admin');
        $decoded = $this->jwt->decode($pair['access_token']);
        $this->assertEquals('admin@travelplanner.com', $decoded['email']);
    }

    public function testLoginTokenContainsRole(): void {
        $pair = $this->jwt->generateTokenPair(1, 'admin@test.com', 'admin');
        $decoded = $this->jwt->decode($pair['access_token']);
        $this->assertEquals('admin', $decoded['role']);
    }

    public function testAdminTokenHasAdminRole(): void {
        $pair = $this->jwt->generateTokenPair(1, 'admin@test.com', 'admin');
        $decoded = $this->jwt->decode($pair['access_token']);
        $this->assertEquals('admin', $decoded['role']);
    }

    public function testUserTokenDoesNotHaveAdminRole(): void {
        $pair = $this->jwt->generateTokenPair(2, 'user@test.com', 'user');
        $decoded = $this->jwt->decode($pair['access_token']);
        $this->assertNotEquals('admin', $decoded['role']);
        $this->assertEquals('user', $decoded['role']);
    }

    public function testModeratorTokenHasModeratorRole(): void {
        $pair = $this->jwt->generateTokenPair(3, 'mod@test.com', 'moderator');
        $decoded = $this->jwt->decode($pair['access_token']);
        $this->assertEquals('moderator', $decoded['role']);
    }

    public function testTokenExpiresInFuture(): void {
        $pair = $this->jwt->generateTokenPair(1, 'test@test.com', 'user');
        $decoded = $this->jwt->decode($pair['access_token']);
        $this->assertGreaterThan(time(), $decoded['exp']);
    }

    public function testTokenHasIssuedAt(): void {
        $pair = $this->jwt->generateTokenPair(1, 'test@test.com', 'user');
        $decoded = $this->jwt->decode($pair['access_token']);
        $this->assertArrayHasKey('iat', $decoded);
    }

    public function testRefreshTokenCannotBeUsedAsAccess(): void {
        $pair = $this->jwt->generateTokenPair(1, 'test@test.com', 'user');
        $decoded = $this->jwt->decode($pair['refresh_token']);
        $this->assertEquals('refresh', $decoded['type']);
    }
}
