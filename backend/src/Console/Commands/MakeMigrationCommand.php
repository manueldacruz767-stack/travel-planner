<?php
namespace App\Console\Commands;

use App\Console\Command;

class MakeMigrationCommand extends Command {
    protected string $name = 'make:migration';
    protected string $description = 'Create a new migration file';

    public function execute(array $args): int {
        $name = $args[0] ?? null;
        if (!$name) {
            $this->error('Migration name is required.');
            $this->line('Usage: php console make:migration create_table_name');
            return 1;
        }

        $name = preg_replace('/[^a-z0-9_]/', '', strtolower($name));
        $timestamp = date('Ymd_His');
        $filename = "{$timestamp}_{$name}.sql";
        $path = BASE_PATH . "/migrations/{$filename}";

        $content = <<<SQL
-- Migration: {$name}
-- Created: {$filename}

-- Write your SQL here
-- Example:
-- CREATE TABLE IF NOT EXISTS example_table (
--     id INT AUTO_INCREMENT PRIMARY KEY,
--     name VARCHAR(255) NOT NULL,
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- );

SQL;

        file_put_contents($path, $content);
        $this->info("Migration created: {$path}");
        return 0;
    }
}
