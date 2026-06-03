<?php
namespace App\Console\Commands;

use App\Console\Command;

class TestCommand extends Command {
    protected string $name = 'test';
    protected string $description = 'Run the PHP test suite';

    public function execute(array $args): int {
        $filter = null;
        $type = 'all';
        $verbose = false;

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--filter=')) {
                $filter = substr($arg, 9);
            } elseif (str_starts_with($arg, '--type=')) {
                $type = substr($arg, 7);
            } elseif ($arg === '--verbose' || $arg === '-v') {
                $verbose = true;
            }
        }

        require_once BASE_PATH . '/tests/TestCase.php';
        require_once BASE_PATH . '/tests/helpers.php';

        $testDirs = [];
        if ($type === 'all' || $type === 'unit') {
            $testDirs[] = BASE_PATH . '/tests/Unit';
        }
        if ($type === 'all' || $type === 'integration') {
            $testDirs[] = BASE_PATH . '/tests/Integration';
        }

        $testFiles = [];
        foreach ($testDirs as $dir) {
            if (is_dir($dir)) {
                foreach (glob($dir . '/*Test.php') as $file) {
                    $testFiles[] = $file;
                }
            }
        }

        if (empty($testFiles)) {
            $this->warn('No test files found.');
            return 0;
        }

        $this->info('Running tests...');
        $this->line(str_repeat('─', 60));

        $totalTests = 0;
        $passedTests = 0;
        $failedTests = 0;
        $startTime = microtime(true);

        foreach ($testFiles as $file) {
            $filename = basename($file);
            if ($filter && !str_contains($filename, $filter)) {
                continue;
            }

            require_once $file;

            $className = $this->getClassName($file);
            if (!$className || !class_exists($className)) {
                $this->warn("  ⚠  {$filename}: class not found");
                continue;
            }

            $reflection = new \ReflectionClass($className);
            if (!$reflection->isSubclassOf(\App\Tests\TestCase::class)) {
                continue;
            }

            $instance = $reflection->newInstance();
            $methods = $reflection->getMethods(\ReflectionMethod::IS_PUBLIC);

            foreach ($methods as $method) {
                if (!str_starts_with($method->getName(), 'test')) {
                    continue;
                }

                $totalTests++;
                $testName = $method->getName();
                $testLabel = $filename . '::' . $testName;

                try {
                    if ($reflection->hasMethod('setUp')) {
                        $instance->setUp();
                    }

                    $method->invoke($instance);

                    $this->line("  \033[32m✓\033[0m {$testLabel}");
                    $passedTests++;
                } catch (\Throwable $e) {
                    $this->line("  \033[31m✗\033[0m {$testLabel}");
                    $failedTests++;

                    if ($verbose) {
                        $this->line("    \033[31m{$e->getMessage()}\033[0m");
                        $this->line("    File: {$e->getFile()}:{$e->getLine()}");
                    }
                } finally {
                    if ($reflection->hasMethod('tearDown')) {
                        $instance->tearDown();
                    }
                }
            }
        }

        $elapsed = round((microtime(true) - $startTime) * 1000, 2);
        $this->line(str_repeat('─', 60));

        $total = $passedTests + $failedTests;
        if ($failedTests === 0) {
            $this->info("✓ {$passedTests}/{$total} tests passed ({$elapsed}ms)");
        } else {
            $this->error("✗ {$failedTests}/{$total} tests failed ({$elapsed}ms)");
        }

        return $failedTests > 0 ? 1 : 0;
    }

    private function getClassName(string $file): ?string {
        $content = file_get_contents($file);
        if (preg_match('/^namespace\s+(.+?);/m', $content, $m)) {
            $namespace = $m[1];
        } else {
            $namespace = '';
        }
        if (preg_match('/^class\s+(\w+)/m', $content, $m)) {
            $class = $m[1];
        } else {
            return null;
        }
        return $namespace ? "{$namespace}\\{$class}" : $class;
    }
}
