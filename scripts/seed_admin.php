<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use Velox\Database;

$email = trim((string) ($_ENV['DEV_LOGIN_EMAIL'] ?? 'admin@velox.coditium.com'));
$name = 'Velox Admin';
$password = (string) ($_ENV['ADMIN_PASSWORD'] ?? $_ENV['DEV_LOGIN_PASSWORD'] ?? '');

if ($password === '') {
    fwrite(STDERR, "Set ADMIN_PASSWORD or DEV_LOGIN_PASSWORD in .env before seeding.\n");
    exit(1);
}

$pdo = null;
$last = null;

for ($i = 1; $i <= 12; $i++) {
    try {
        $pdo = Database::connection();
        echo "Connected (attempt {$i})\n";
        break;
    } catch (Throwable $e) {
        $last = $e;
        echo "Attempt {$i} failed: {$e->getMessage()}\n";
        usleep(1500000);
    }
}

if (!$pdo) {
    fwrite(STDERR, 'DB unavailable: ' . ($last?->getMessage() ?? 'unknown') . "\n");
    exit(1);
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY users_email_unique (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare(
    'INSERT INTO users (name, email, password_hash)
     VALUES (:name, :email, :password_hash)
     ON DUPLICATE KEY UPDATE
        name = VALUES(name),
        password_hash = VALUES(password_hash)'
);
$stmt->execute([
    ':name' => $name,
    ':email' => $email,
    ':password_hash' => $hash,
]);

echo "Admin ready\n";
echo "Email: {$email}\n";
echo "Password: (from .env)\n";
