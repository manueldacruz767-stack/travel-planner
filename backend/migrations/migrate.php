<?php
/**
 * Migration Runner
 * Usage: php migrations/migrate.php
 */

$baseDir = dirname(__DIR__);

// Load environment
if (file_exists($baseDir . '/.env')) {
    $dotenv = parse_ini_file($baseDir . '/.env');
    if (is_array($dotenv)) {
        foreach ($dotenv as $key => $value) {
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

function env($key, $default = null) {
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === null) return $default;
    $lower = strtolower($value);
    if ($lower === 'true') return true;
    if ($lower === 'false') return false;
    if ($lower === 'null') return null;
    return $value;
}

$config = require $baseDir . '/config/database.php';
$host = $config['host'] ?? '127.0.0.1';
$port = $config['port'] ?? '3306';
$user = $config['username'] ?? 'root';
$pass = $config['password'] ?? '';
$charset = $config['charset'] ?? 'utf8mb4';

try {
    $pdo = new PDO("mysql:host={$host};port={$port};charset={$charset}", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $migrationsDir = __DIR__;
    $files = glob($migrationsDir . '/*.sql');
    sort($files);

    echo "=== Travel Planner - Database Migration ===\n\n";

    foreach ($files as $file) {
        $filename = basename($file);
        echo "Running: {$filename}... ";

        $sql = file_get_contents($file);

        $statements = [];
        $parts = explode(';', $sql);
        foreach ($parts as $part) {
            $part = trim($part);
            if (!empty($part) && strpos($part, '--') !== 0) {
                $statements[] = $part;
            }
        }

        foreach ($statements as $statement) {
            $pdo->exec($statement);
        }

        echo "OK\n";
    }

    echo "\nMigration completed successfully!\n";
} catch (PDOException $e) {
    echo "\nERROR: " . $e->getMessage() . "\n";
    exit(1);
}
