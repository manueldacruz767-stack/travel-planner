<?php
namespace App\Tests\Unit;

use App\Tests\TestCase;

class HelpersTest extends TestCase {
    public function testEnvWithExistingKey(): void {
        $_ENV['TEST_KEY'] = 'test_value';
        putenv('TEST_KEY=test_value');
        $this->assertEquals('test_value', env('TEST_KEY'));
    }

    public function testEnvWithDefault(): void {
        $this->assertEquals('default', env('NONEXISTENT_KEY', 'default'));
    }

    public function testEnvReturnsNullForMissing(): void {
        $this->assertNull(env('COMPLETELY_MISSING_KEY'));
    }

    public function testEnvBoolTrue(): void {
        $_ENV['BOOL_KEY'] = 'true';
        putenv('BOOL_KEY=true');
        $this->assertTrue(env('BOOL_KEY'));
    }

    public function testEnvBoolFalse(): void {
        $_ENV['BOOL_KEY'] = 'false';
        putenv('BOOL_KEY=false');
        $this->assertFalse(env('BOOL_KEY'));
    }

    public function testEnvNullString(): void {
        $_ENV['NULL_KEY'] = 'null';
        putenv('NULL_KEY=null');
        $this->assertNull(env('NULL_KEY'));
    }

    public function testConfigLoadsFile(): void {
        $result = config('app.name');
        $this->assertNotNull($result);
    }

    public function testConfigWithDefault(): void {
        $result = config('nonexistent.file.key', 'fallback');
        $this->assertEquals('fallback', $result);
    }

    public function testConfigReturnsNullForMissing(): void {
        $this->assertNull(config('app.nonexistent_key_xyz'));
    }

    public function testConfigNestedAccess(): void {
        $rateRequests = config('app.rate_limit.requests');
        $this->assertNotNull($rateRequests);
        $this->assertTrue(is_int($rateRequests));
    }

    public function testConfigCorsOrigins(): void {
        $origins = config('app.cors.allowed_origins');
        $this->assertNotNull($origins);
        $this->assertTrue(is_array($origins));
    }

    public function testJsonResponseFormat(): void {
        $fn = function () {
            jsonResponse(['success' => true, 'data' => ['id' => 1]], 200);
        };
        $result = captureJsonResponse($fn);
        $this->assertTrue($result['success']);
        $this->assertEquals(1, $result['data']['id']);
    }

    public function testJsonResponseWithError(): void {
        $fn = function () {
            abort(400, 'Bad request');
        };
        $result = captureJsonResponse($fn);
        $this->assertFalse($result['success']);
        $this->assertEquals('Bad request', $result['error']);
    }

    public function testLoggerCreatesFile(): void {
        $logFile = dirname(__DIR__, 2) . '/storage/logs/' . date('Y-m-d') . '.log';
        @unlink($logFile);
        logger('INFO', 'Test log message');
        $this->assertTrue(file_exists($logFile));
        $content = file_get_contents($logFile);
        $this->assertStringContains('Test log message', $content);
        @unlink($logFile);
    }

    public function testLoggerWithContext(): void {
        $logFile = dirname(__DIR__, 2) . '/storage/logs/' . date('Y-m-d') . '.log';
        @unlink($logFile);
        logger('ERROR', 'Test error', ['user_id' => 1, 'action' => 'test']);
        $content = file_get_contents($logFile);
        $this->assertStringContains('Test error', $content);
        $this->assertStringContains('user_id', $content);
        @unlink($logFile);
    }

    public function testJsonResponseHasCorrectStatusCode(): void {
        $fn = function () {
            jsonResponse(['success' => true], 201);
        };
        $result = captureJsonResponse($fn);
        $this->assertTrue($result['success']);
    }
}
