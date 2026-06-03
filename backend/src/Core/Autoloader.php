<?php
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = dirname(__DIR__) . '/';
    $testDir = dirname(__DIR__, 2) . '/tests/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $relativePath = str_replace('\\', '/', $relativeClass) . '.php';

    $paths = [
        $baseDir . $relativePath,
        $testDir . $relativePath,
    ];

    foreach ($paths as $file) {
        if (file_exists($file)) {
            require $file;
            return;
        }
    }
});
