<?php
namespace App\Console\Commands;

use App\Console\Command;

class MakeModelCommand extends Command {
    protected string $name = 'make:model';
    protected string $description = 'Create a new model class';

    public function execute(array $args): int {
        $name = $args[0] ?? null;
        if (!$name) {
            $this->error('Model name is required.');
            $this->line('Usage: php console make:model ModelName');
            return 1;
        }

        $name = ucfirst(preg_replace('/[^a-zA-Z0-9]/', '', $name));

        $path = SRC_PATH . "/Models/{$name}.php";
        if (file_exists($path)) {
            $this->error("Model {$name} already exists.");
            return 1;
        }

        $table = strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $name)) . 's';

        $content = <<<PHP
<?php
namespace App\\Models;

use App\\Core\\Database;

class {$name} {
    protected static string \$table = '{$table}';

    public static function find(int \$id): ?array {
        \$db = Database::getInstance();
        return \$db->fetchOne('SELECT * FROM ' . static::\$table . ' WHERE id = ?', [\$id]);
    }

    public static function all(array \$conditions = []): array {
        \$db = Database::getInstance();
        \$sql = 'SELECT * FROM ' . static::\$table;
        \$params = [];

        if (!empty(\$conditions)) {
            \$clauses = [];
            foreach (\$conditions as \$key => \$value) {
                \$clauses[] = "{\$key} = ?";
                \$params[] = \$value;
            }
            \$sql .= ' WHERE ' . implode(' AND ', \$clauses);
        }

        \$sql .= ' ORDER BY created_at DESC';
        return \$db->fetchAll(\$sql, \$params);
    }

    public static function create(array \$data): int {
        \$db = Database::getInstance();
        return \$db->insert(static::\$table, \$data);
    }

    public static function update(int \$id, array \$data): int {
        \$db = Database::getInstance();
        return \$db->update(static::\$table, \$data, 'id = ?', ['id' => \$id]);
    }

    public static function delete(int \$id): int {
        \$db = Database::getInstance();
        return \$db->delete(static::\$table, 'id = ?', [\$id]);
    }

    public static function count(array \$conditions = []): int {
        \$db = Database::getInstance();
        \$sql = 'SELECT COUNT(*) as count FROM ' . static::\$table;

        if (!empty(\$conditions)) {
            \$clauses = [];
            \$params = [];
            foreach (\$conditions as \$key => \$value) {
                \$clauses[] = "{\$key} = ?";
                \$params[] = \$value;
            }
            \$sql .= ' WHERE ' . implode(' AND ', \$clauses);
        }

        \$result = \$db->fetchOne(\$sql, \$params ?? []);
        return (int) (\$result['count'] ?? 0);
    }

    public static function paginate(int \$page = 1, int \$perPage = 15): array {
        \$db = Database::getInstance();
        \$total = static::count();
        \$offset = (\$page - 1) * \$perPage;
        \$items = \$db->fetchAll(
            'SELECT * FROM ' . static::\$table . ' ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [\$perPage, \$offset]
        );

        return [
            'data' => \$items,
            'page' => \$page,
            'per_page' => \$perPage,
            'total' => \$total,
            'last_page' => max(1, (int) ceil(\$total / \$perPage)),
        ];
    }
}
PHP;

        file_put_contents($path, $content);
        $this->info("Model created: {$path}");
        return 0;
    }
}
