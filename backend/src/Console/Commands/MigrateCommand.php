<?php
namespace App\Console\Commands;

use App\Console\Command;

class MigrateCommand extends Command {
    protected string $name = 'migrate';
    protected string $description = 'Run all pending database migrations';

    public function execute(array $args): int {
        $this->info('Running migrations...');

        $migrationsDir = BASE_PATH . '/migrations';
        $files = glob($migrationsDir . '/*.sql');
        sort($files);

        if (empty($files)) {
            $this->warn('No migration files found.');
            return 0;
        }

        $executed = $this->getExecutedMigrations();
        $count = 0;

        foreach ($files as $file) {
            $basename = basename($file);
            if (in_array($basename, $executed)) {
                $this->line("  ⏭  {$basename} (already executed)");
                continue;
            }

            $sql = file_get_contents($file);
            $statements = explode(';', $sql);

            try {
                $db = \App\Core\Database::getInstance();
                $db->beginTransaction();

                foreach ($statements as $stmt) {
                    $stmt = trim($stmt);
                    if (!empty($stmt)) {
                        $db->query($stmt);
                    }
                }

                $db->query(
                    'INSERT INTO migrations (migration, executed_at) VALUES (?, NOW())',
                    [$basename]
                );

                $db->commit();
                $this->line("  ✅ {$basename}");
                $count++;
            } catch (\Exception $e) {
                $db->rollback();
                $this->error("  ❌ {$basename}: {$e->getMessage()}");
                return 1;
            }
        }

        if ($count === 0) {
            $this->info('All migrations are up to date.');
        } else {
            $this->info("Executed {$count} migration(s) successfully.");
        }

        return 0;
    }

    private function getExecutedMigrations(): array {
        try {
            $db = \App\Core\Database::getInstance();
            $rows = $db->fetchAll('SELECT migration FROM migrations ORDER BY migration');
            return array_column($rows, 'migration');
        } catch (\Exception $e) {
            return [];
        }
    }
}
