<?php
namespace App\Console\Commands;

use App\Console\Command;

class RouteListCommand extends Command {
    protected string $name = 'route:list';
    protected string $description = 'Display all registered API routes';

    public function execute(array $args): int {
        $this->info('Fetching registered routes...');

        $router = new \App\Core\Router();

        ob_start();
        require BASE_PATH . '/public/index.php';
        ob_get_clean();

        $routes = $router->getRoutes();

        if (empty($routes)) {
            $this->warn('No routes registered.');
            return 0;
        }

        $this->line("");
        $rows = [];
        foreach ($routes as $route) {
            $middleware = $route['middleware'] ?? [];
            $rows[] = [
                strtoupper($route['method'] ?? 'GET'),
                $route['path'] ?? '',
                $route['handler'] ?? '',
                !empty($middleware) ? implode(', ', array_map(fn($m) => basename(str_replace('\\', '/', $m)), $middleware)) : '-',
            ];
        }

        usort($rows, fn($a, $b) => strcmp($a[1], $b[1]));

        $this->table(['Method', 'Path', 'Handler', 'Middleware'], $rows);
        $this->line("  Total: " . count($rows) . " routes\n");

        return 0;
    }
}
