<?php
namespace App\Tests\Unit;

use App\Tests\TestCase;

class ModelTest extends TestCase {
    public function testUserModelFindReturnsArray(): void {
        $user = \App\Models\User::find(1);
        $this->assertNotNull($user);
        $this->assertArrayHasKey('id', $user);
        $this->assertArrayHasKey('name', $user);
        $this->assertArrayHasKey('email', $user);
        $this->assertArrayHasKey('role', $user);
    }

    public function testUserModelOmitsPassword(): void {
        $user = \App\Models\User::find(1);
        $this->assertArrayNotHasKey('password', $user);
    }

    public function testUserModelReturnsNullForInvalid(): void {
        $user = \App\Models\User::find(99999);
        $this->assertNull($user);
    }

    public function testUserFindWithPasswordReturnsPassword(): void {
        $user = \App\Models\User::findWithPassword(1);
        $this->assertNotNull($user);
        $this->assertArrayHasKey('password', $user);
    }

    public function testUserFindByEmail(): void {
        $user = \App\Models\User::findByEmail('admin@travelplanner.com');
        $this->assertNotNull($user);
        $this->assertEquals('admin@travelplanner.com', $user['email']);
        $this->assertArrayNotHasKey('password', $user);
    }

    public function testUserFindByEmailWithPassword(): void {
        $user = \App\Models\User::findByEmailWithPassword('admin@travelplanner.com');
        $this->assertNotNull($user);
        $this->assertArrayHasKey('password', $user);
    }

    public function testUserFindByEmailReturnsNullForInvalid(): void {
        $user = \App\Models\User::findByEmail('nonexistent@test.com');
        $this->assertNull($user);
    }

    public function testUserPaginate(): void {
        $result = \App\Models\User::paginate(1, 5);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('page', $result);
        $this->assertArrayHasKey('per_page', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('last_page', $result);
        $this->assertEquals(1, $result['page']);
        $this->assertEquals(5, $result['per_page']);
    }

    public function testTravelModelFind(): void {
        $travel = \App\Models\Travel::find(1);
        if ($travel) {
            $this->assertArrayHasKey('id', $travel);
            $this->assertArrayHasKey('destination', $travel);
            $this->assertArrayHasKey('user_id', $travel);
        }
        $this->assertTrue(true);
    }

    public function testAuditLogModel(): void {
        $log = \App\Models\AuditLog::recent(1);
        $this->assertNotNull($log);
        $this->assertIsArray($log);
    }

    public function testAdminNotificationModel(): void {
        $notifications = \App\Models\AdminNotification::findByRecipient('all');
        $this->assertNotNull($notifications);
        $this->assertIsArray($notifications);
    }

    public function testUserCount(): void {
        $count = \App\Models\User::count();
        $this->assertGreaterThan(0, $count);
    }
}
