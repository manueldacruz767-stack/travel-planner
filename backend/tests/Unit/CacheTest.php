<?php
namespace App\Tests\Unit;

use App\Tests\TestCase;
use App\Services\CacheService;

class CacheTest extends TestCase {
    private string $testDir;
    private CacheService $cache;

    public function setUp(): void {
        $this->testDir = sys_get_temp_dir() . '/travel_cache_test_' . uniqid();
        mkdir($this->testDir, 0777, true);
        $this->cache = new CacheService($this->testDir);
    }

    public function tearDown(): void {
        array_map('unlink', glob($this->testDir . '/*'));
        rmdir($this->testDir);
    }

    public function testSetAndGet(): void {
        $this->cache->set('test_key', ['data' => 'test_value'], 60);
        $result = $this->cache->get('test_key');
        $this->assertNotNull($result);
        $this->assertEquals('test_value', $result['data']);
    }

    public function testGetReturnsNullForMissing(): void {
        $result = $this->cache->get('nonexistent_key');
        $this->assertNull($result);
    }

    public function testGetReturnsNullAfterExpiry(): void {
        $this->cache->set('expiring_key', 'value', 0);
        usleep(1000);
        $result = $this->cache->get('expiring_key');
        $this->assertNull($result);
    }

    public function testDelete(): void {
        $this->cache->set('delete_key', 'value', 60);
        $this->cache->delete('delete_key');
        $result = $this->cache->get('delete_key');
        $this->assertNull($result);
    }

    public function testClearAll(): void {
        $this->cache->set('key1', 'val1', 60);
        $this->cache->set('key2', 'val2', 60);
        $this->cache->clear();
        $this->assertNull($this->cache->get('key1'));
        $this->assertNull($this->cache->get('key2'));
    }

    public function testHasReturnsTrue(): void {
        $this->cache->set('exists_key', 'value', 60);
        $this->assertTrue($this->cache->has('exists_key'));
    }

    public function testHasReturnsFalse(): void {
        $this->assertFalse($this->cache->has('missing_key'));
    }

    public function testRememberCallback(): void {
        $called = false;
        $result = $this->cache->remember('callback_key', 60, function () use (&$called) {
            $called = true;
            return 'callback_result';
        });
        $this->assertEquals('callback_result', $result);
        $this->assertTrue($called);

        $called = false;
        $result2 = $this->cache->remember('callback_key', 60, function () use (&$called) {
            $called = true;
            return 'should_not_be_called';
        });
        $this->assertEquals('callback_result', $result2);
        $this->assertFalse($called);
    }

    public function testMultipleSetAndGet(): void {
        $data = ['a' => 1, 'b' => 2, 'c' => 3];
        $this->cache->set('multi', $data, 60);
        $result = $this->cache->get('multi');
        $this->assertEquals($data, $result);
    }

    public function testIncrement(): void {
        $this->cache->set('counter', 0, 60);
        $this->cache->set('counter', 1, 60);
        $result = $this->cache->get('counter');
        $this->assertEquals(1, $result);
    }
}
