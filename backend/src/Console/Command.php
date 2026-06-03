<?php
namespace App\Console;

abstract class Command {
    protected string $name;
    protected string $description = '';
    protected array $args = [];

    abstract public function execute(array $args): int;

    public function getName(): string {
        return $this->name;
    }

    public function getDescription(): string {
        return $this->description;
    }

    protected function info(string $message): void {
        echo "\033[32m[INFO]\033[0m {$message}\n";
    }

    protected function warn(string $message): void {
        echo "\033[33m[WARN]\033[0m {$message}\n";
    }

    protected function error(string $message): void {
        echo "\033[31m[ERROR]\033[0m {$message}\n";
    }

    protected function line(string $message = ''): void {
        echo "{$message}\n";
    }

    protected function table(array $headers, array $rows): void {
        $widths = array_map(fn($h) => strlen($h), $headers);
        foreach ($rows as $row) {
            foreach ($row as $i => $cell) {
                $widths[$i] = max($widths[$i] ?? 0, strlen((string)$cell));
            }
        }

        $border = '+' . implode('+', array_map(fn($w) => str_repeat('-', $w + 2), $widths)) . '+';
        $this->line($border);

        $headerRow = '|';
        foreach ($headers as $i => $h) {
            $headerRow .= ' ' . str_pad($h, $widths[$i]) . ' |';
        }
        $this->line($headerRow);
        $this->line($border);

        foreach ($rows as $row) {
            $rowStr = '|';
            foreach ($row as $i => $cell) {
                $rowStr .= ' ' . str_pad((string)$cell, $widths[$i]) . ' |';
            }
            $this->line($rowStr);
        }
        $this->line($border);
    }

    protected function confirm(string $question): bool {
        echo "{$question} [y/N] ";
        $handle = fopen('php://stdin', 'r');
        $answer = strtolower(trim(fgets($handle)));
        return $answer === 'y' || $answer === 'yes';
    }

    protected function ask(string $question, string $default = ''): string {
        echo "{$question}" . ($default ? " [{$default}]" : '') . ': ';
        $handle = fopen('php://stdin', 'r');
        $answer = trim(fgets($handle));
        return $answer ?: $default;
    }

    protected function progressBar(int $current, int $total, string $label = ''): void {
        $width = 40;
        $progress = $total > 0 ? $current / $total : 0;
        $filled = (int)round($width * $progress);
        $bar = str_repeat('█', $filled) . str_repeat('░', $width - $filled);
        $percent = round($progress * 100, 1);
        echo "\r\033[K{$label} [{$bar}] {$percent}% ({$current}/{$total})";
        if ($current >= $total) echo "\n";
    }
}
