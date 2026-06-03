<?php
namespace App\Tests;

abstract class TestCase {
    protected array $exceptionHandlers = [];

    public function setUp(): void {}

    public function tearDown(): void {}

    protected function assertEquals($expected, $actual, string $message = ''): void {
        $this->assertThat(
            $expected === $actual,
            "Expected " . $this->export($expected) . " but got " . $this->export($actual),
            $message
        );
    }

    protected function assertNotEquals($expected, $actual, string $message = ''): void {
        $this->assertThat(
            $expected !== $actual,
            "Expected value not equal to " . $this->export($expected),
            $message
        );
    }

    protected function assertTrue($condition, string $message = ''): void {
        $this->assertThat((bool)$condition, "Expected true but got " . $this->export($condition), $message);
    }

    protected function assertFalse($condition, string $message = ''): void {
        $this->assertThat(!$condition, "Expected false but got " . $this->export($condition), $message);
    }

    protected function assertNull($value, string $message = ''): void {
        $this->assertThat($value === null, "Expected null but got " . $this->export($value), $message);
    }

    protected function assertNotNull($value, string $message = ''): void {
        $this->assertThat($value !== null, "Expected non-null value", $message);
    }

    protected function assertEmpty($value, string $message = ''): void {
        $this->assertThat(empty($value), "Expected empty value but got " . $this->export($value), $message);
    }

    protected function assertNotEmpty($value, string $message = ''): void {
        $this->assertThat(!empty($value), "Expected non-empty value", $message);
    }

    protected function assertInstanceOf(string $expectedClass, $actual, string $message = ''): void {
        $this->assertThat(
            $actual instanceof $expectedClass,
            "Expected instance of {$expectedClass} but got " . (is_object($actual) ? get_class($actual) : gettype($actual)),
            $message
        );
    }

    protected function assertArrayHasKey(string $key, array $array, string $message = ''): void {
        $this->assertThat(
            array_key_exists($key, $array),
            "Expected array to have key '{$key}'",
            $message
        );
    }

    protected function assertArrayNotHasKey(string $key, array $array, string $message = ''): void {
        $this->assertThat(
            !array_key_exists($key, $array),
            "Expected array to NOT have key '{$key}'",
            $message
        );
    }

    protected function assertStringContains(string $needle, string $haystack, string $message = ''): void {
        $this->assertThat(
            strpos($haystack, $needle) !== false,
            "Expected string to contain '{$needle}'",
            $message
        );
    }

    protected function assertStringStartsWith(string $prefix, string $string, string $message = ''): void {
        $this->assertThat(
            strpos($string, $prefix) === 0,
            "Expected string to start with '{$prefix}'",
            $message
        );
    }

    protected function assertGreaterThan($expected, $actual, string $message = ''): void {
        $this->assertThat(
            $actual > $expected,
            "Expected {$actual} to be greater than {$expected}",
            $message
        );
    }

    protected function assertLessThan($expected, $actual, string $message = ''): void {
        $this->assertThat(
            $actual < $expected,
            "Expected {$actual} to be less than {$expected}",
            $message
        );
    }

    protected function assertCount(int $expected, array $array, string $message = ''): void {
        $this->assertThat(
            count($array) === $expected,
            "Expected count {$expected} but got " . count($array),
            $message
        );
    }

    protected function assertJson(string $string, string $message = ''): void {
        json_decode($string);
        $this->assertThat(
            json_last_error() === JSON_ERROR_NONE,
            "Expected valid JSON: " . json_last_error_msg(),
            $message
        );
    }

    protected function assertMatchesPattern(string $pattern, string $string, string $message = ''): void {
        $this->assertThat(
            (bool)preg_match($pattern, $string),
            "Expected string to match pattern '{$pattern}'",
            $message
        );
    }

    protected function expectException(string $exceptionClass): void {
        $this->exceptionHandlers[] = $exceptionClass;
    }

    private function assertThat(bool $condition, string $failureMessage, string $message): void {
        if (!$condition) {
            $fullMessage = $message ? "{$message}: {$failureMessage}" : $failureMessage;
            throw new TestFailureException($fullMessage);
        }
    }

    private function export($value): string {
        if ($value === null) return 'null';
        if ($value === true) return 'true';
        if ($value === false) return 'false';
        if (is_string($value)) return "'{$value}'";
        if (is_array($value)) return json_encode($value, JSON_UNESCAPED_UNICODE);
        if (is_object($value)) return get_class($value);
        return (string)$value;
    }
}

class TestFailureException extends \RuntimeException {}
