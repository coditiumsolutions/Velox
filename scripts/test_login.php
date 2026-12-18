<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use Velox\Auth;
use Velox\Database;

$email = trim((string) ($_ENV['DEV_LOGIN_EMAIL'] ?? ''));
$password = (string) ($_ENV['DEV_LOGIN_PASSWORD'] ?? '');

if ($email === '' || $password === '') {
    fwrite(STDERR, "Set DEV_LOGIN_EMAIL and DEV_LOGIN_PASSWORD in .env to run this check.\n");
    exit(1);
}

$pdo = Database::connection();
$user = $pdo->prepare('SELECT id, email, password_hash FROM users WHERE email = :email LIMIT 1');
$user->execute([':email' => $email]);
$row = $user->fetch();

echo 'User found: ' . ($row ? 'yes' : 'no') . PHP_EOL;
if ($row) {
    echo 'Password ok: ' . (password_verify($password, $row['password_hash']) ? 'yes' : 'no') . PHP_EOL;
}

echo 'Auth attempt: ' . (Auth::attempt($email, $password) ? 'yes' : 'no') . PHP_EOL;
echo 'Session user: ' . json_encode(Auth::user()) . PHP_EOL;
