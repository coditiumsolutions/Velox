<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use Velox\Database;

echo "Autoload: OK\n";

try {
    $pdo = Database::connection();
    echo 'Database: Connected (' . $pdo->query('SELECT VERSION()')->fetchColumn() . ")\n";
} catch (Throwable $e) {
    echo 'Database: ' . $e->getMessage() . "\n";
    echo "Start MySQL in XAMPP, then run: mysql -u root < sql/schema.sql\n";
}
