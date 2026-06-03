<?php
function createRequest(string $method, string $uri, array $body = [], array $headers = []): array {
    return [
        'method' => $method,
        'uri' => $uri,
        'body' => $body,
        'headers' => $headers,
    ];
}

function captureOutput(callable $fn): string {
    ob_start();
    $fn();
    return ob_get_clean();
}

function captureJsonResponse(callable $fn): array {
    $output = captureOutput($fn);
    $decoded = json_decode($output, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['success' => false, 'error' => 'Invalid JSON: ' . json_last_error_msg(), '_raw' => $output];
    }
    return $decoded ?? [];
}

function withEnv(string $key, $value, callable $fn) {
    $original = $_ENV[$key] ?? null;
    $_ENV[$key] = $value;
    putenv("{$key}={$value}");
    try {
        $fn();
    } finally {
        if ($original !== null) {
            $_ENV[$key] = $original;
            putenv("{$key}={$original}");
        } else {
            unset($_ENV[$key]);
            putenv($key);
        }
    }
}

function createTempFile(string $content): string {
    $path = tempnam(sys_get_temp_dir(), 'test_');
    file_put_contents($path, $content);
    return $path;
}

function removeTempFile(string $path): void {
    if (file_exists($path)) {
        unlink($path);
    }
}
