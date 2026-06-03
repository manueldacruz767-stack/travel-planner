<?php
namespace App\Console;

use App\Console\Commands\MigrateCommand;
use App\Console\Commands\SeedCommand;
use App\Console\Commands\CacheClearCommand;
use App\Console\Commands\KeyGenerateCommand;
use App\Console\Commands\RouteListCommand;
use App\Console\Commands\TestCommand;
use App\Console\Commands\MakeControllerCommand;
use App\Console\Commands\MakeModelCommand;
use App\Console\Commands\MakeMigrationCommand;

class CommandRegistry {
    private array $commands = [];

    public function __construct() {
        $this->register(new MigrateCommand());
        $this->register(new SeedCommand());
        $this->register(new CacheClearCommand());
        $this->register(new KeyGenerateCommand());
        $this->register(new RouteListCommand());
        $this->register(new TestCommand());
        $this->register(new MakeControllerCommand());
        $this->register(new MakeModelCommand());
        $this->register(new MakeMigrationCommand());
    }

    public function register(Command $command): void {
        $this->commands[$command->getName()] = $command;
    }

    public function run(array $argv): void {
        array_shift($argv);
        $name = $argv[0] ?? null;

        if (!$name || $name === 'list') {
            $this->listCommands();
            return;
        }

        if ($name === '--help' || $name === '-h') {
            $this->listCommands();
            return;
        }

        if (!isset($this->commands[$name])) {
            echo "\033[31mCommand not found:\033[0m {$name}\n\n";
            $this->listCommands();
            exit(1);
        }

        $args = array_slice($argv, 1);
        $exitCode = $this->commands[$name]->execute($args);
        exit($exitCode);
    }

    private function listCommands(): void {
        echo "\n\033[36mTravel Planner CLI\033[0m\n";
        echo str_repeat('─', 50) . "\n\n";

        $rows = [];
        foreach ($this->commands as $cmd) {
            $rows[] = [$cmd->getName(), $cmd->getDescription()];
        }

        usort($rows, fn($a, $b) => strcmp($a[0], $b[0]));

        $command = new class extends Command {
            public function __construct() { $this->name = ''; }
            public function execute(array $args): int { return 0; }
        };
        $command->table(['Command', 'Description'], $rows);
        echo "\n";
    }
}
