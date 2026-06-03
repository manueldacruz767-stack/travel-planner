<?php
namespace App\Console\Commands;

use App\Console\Command;

class CacheClearCommand extends Command {
    protected string $name = 'cache:clear';
    protected string $description = 'Clear all cached files';

    public function execute(array $args): int {
        $this->info('Clearing cache...');

        $cacheDir = config('app.cache_dir', BASE_PATH . '/storage/cache');
        if (!is_dir($cacheDir)) {
            $this->warn('Cache directory does not exist.');
            return 0;
        }

        $files = glob($cacheDir . '/*');
        $count = 0;

        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
                $count++;
            }
        }

        $this->info("Cleared {$count} cached file(s).");
        return 0;
    }
}
