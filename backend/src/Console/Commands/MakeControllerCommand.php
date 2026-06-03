<?php
namespace App\Console\Commands;

use App\Console\Command;

class MakeControllerCommand extends Command {
    protected string $name = 'make:controller';
    protected string $description = 'Create a new API controller';

    public function execute(array $args): int {
        $name = $args[0] ?? null;
        if (!$name) {
            $this->error('Controller name is required.');
            $this->line('Usage: php console make:controller ControllerName');
            return 1;
        }

        $name = ucfirst(preg_replace('/[^a-zA-Z0-9]/', '', $name));
        if (!str_ends_with($name, 'Controller')) {
            $name .= 'Controller';
        }

        $path = SRC_PATH . "/Controllers/{$name}.php";
        if (file_exists($path)) {
            $this->error("Controller {$name} already exists.");
            return 1;
        }

        $content = <<<PHP
<?php
namespace App\\Controllers;

use App\\Core\\Request;
use App\\Core\\Database;

class {$name} {
    public function index(Request \$request): void {
        \$db = Database::getInstance();
        \$items = \$db->fetchAll('SELECT * FROM your_table ORDER BY created_at DESC');
        jsonResponse(['success' => true, 'data' => \$items]);
    }

    public function show(Request \$request, array \$params): void {
        \$id = (int) (\$params['id'] ?? 0);
        \$db = Database::getInstance();
        \$item = \$db->fetchOne('SELECT * FROM your_table WHERE id = ?', [\$id]);
        if (!\$item) {
            abort(404, 'Resource not found');
        }
        jsonResponse(['success' => true, 'data' => \$item]);
    }

    public function store(Request \$request): void {
        \$data = \$request->validate([
            'name' => 'required|min:3',
        ]);
        \$db = Database::getInstance();
        \$id = \$db->insert('your_table', ['name' => \$data['name']]);
        jsonResponse(['success' => true, 'id' => \$id], 201);
    }

    public function update(Request \$request, array \$params): void {
        \$id = (int) (\$params['id'] ?? 0);
        \$data = \$request->getBody();
        \$db = Database::getInstance();
        \$db->update('your_table', \$data, 'id = ?', ['id' => \$id]);
        jsonResponse(['success' => true]);
    }

    public function destroy(Request \$request, array \$params): void {
        \$id = (int) (\$params['id'] ?? 0);
        \$db = Database::getInstance();
        \$db->delete('your_table', 'id = ?', [\$id]);
        jsonResponse(['success' => true]);
    }
}
PHP;

        file_put_contents($path, $content);
        $this->info("Controller created: {$path}");
        return 0;
    }
}
