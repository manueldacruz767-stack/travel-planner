<?php
function env(string $key, $default = null) {
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === null) return $default;
    $lower = strtolower($value);
    if ($lower === 'true') return true;
    if ($lower === 'false') return false;
    if ($lower === 'null') return null;
    return $value;
}

function config(string $key, $default = null) {
    static $configs = [];
    $parts = explode('.', $key);
    $file = $parts[0];

    if (!isset($configs[$file])) {
        $path = dirname(__DIR__) . "/config/{$file}.php";
        if (!file_exists($path)) return $default;
        $configs[$file] = require $path;
    }

    $value = $configs[$file];
    for ($i = 1; $i < count($parts); $i++) {
        if (!isset($value[$parts[$i]])) return $default;
        $value = $value[$parts[$i]];
    }

    return $value;
}

function bcrypt(string $value): string {
    return password_hash($value, PASSWORD_BCRYPT);
}

function jsonResponse(array $data, int $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function abort(int $status, string $message) {
    jsonResponse(['success' => false, 'error' => $message], $status);
}

function logger(string $level, string $message, array $context = []) {
    $logDir = dirname(__DIR__) . '/storage/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }

    $date = date('Y-m-d');
    $time = date('H:i:s');
    $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
    $caller = isset($trace[1]) ? $trace[1]['function'] : 'unknown';

    $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
    $line = "[{$date} {$time}] {$level}.{$caller}: {$message}{$contextStr}" . PHP_EOL;

    file_put_contents("{$logDir}/{$date}.log", $line, FILE_APPEND | LOCK_EX);
}
