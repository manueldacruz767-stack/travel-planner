<?php
namespace App\Console\Commands;

use App\Console\Command;

class KeyGenerateCommand extends Command {
    protected string $name = 'key:generate';
    protected string $description = 'Generate a new JWT secret key';

    public function execute(array $args): int {
        $key = bin2hex(random_bytes(48));
        $this->info('Generated JWT secret key:');
        $this->line("\n  \033[33m{$key}\033[0m\n");

        $this->line('You can set it by running:');
        $this->line("  echo \"JWT_SECRET={$key}\" >> backend/.env\n");

        if ($this->confirm('Update .env file automatically?')) {
            $envPath = BASE_PATH . '/.env';
            if (!file_exists($envPath)) {
                $this->error('.env file not found.');
                return 1;
            }
            $content = file_get_contents($envPath);
            if (preg_match('/^JWT_SECRET=.*$/m', $content)) {
                $content = preg_replace('/^JWT_SECRET=.*$/m', "JWT_SECRET={$key}", $content);
            } else {
                $content .= "\nJWT_SECRET={$key}\n";
            }
            file_put_contents($envPath, $content);
            $this->info('JWT secret updated in .env file.');
        }

        return 0;
    }
}
