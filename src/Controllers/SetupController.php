<?php

declare(strict_types=1);

namespace Velox\Controllers;

use Velox\Auth;
use Velox\Database;
use Velox\View;
use PDO;

final class SetupController
{
    public function index(): void
    {
        Auth::requireLogin();
        header('Location: /setup/users');
        exit;
    }

    public function users(): void
    {
        Auth::requireLogin();

        $pdo = Database::connection();
        $users = $pdo->query(
            'SELECT id, name, email, created_at, updated_at
             FROM users
             ORDER BY name ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        View::render('setup/users', [
            'title' => 'Users — Setup — Velox',
            'user' => Auth::user(),
            'users' => $users,
            'flash' => $flash,
        ], 'layouts/app');
    }

    public function createUser(): void
    {
        Auth::requireLogin();

        View::render('setup/user_form', [
            'title' => 'New User — Setup — Velox',
            'user' => Auth::user(),
            'mode' => 'create',
            'formUser' => ['name' => '', 'email' => ''],
            'errors' => [],
        ], 'layouts/app');
    }

    public function storeUser(): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $data = $this->validatedUserInput(requirePassword: true);
        if ($data['errors']) {
            View::render('setup/user_form', [
                'title' => 'New User — Setup — Velox',
                'user' => Auth::user(),
                'mode' => 'create',
                'formUser' => $data['values'],
                'errors' => $data['errors'],
            ], 'layouts/app');
            return;
        }

        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)'
            );
            $stmt->execute([
                ':name' => $data['values']['name'],
                ':email' => $data['values']['email'],
                ':password_hash' => password_hash($data['values']['password'], PASSWORD_DEFAULT),
            ]);
            $_SESSION['flash'] = ['type' => 'ok', 'message' => 'User created successfully.'];
            header('Location: /setup/users');
            exit;
        } catch (\Throwable $e) {
            $data['errors']['email'] = 'Could not create user. Email may already exist.';
            View::render('setup/user_form', [
                'title' => 'New User — Setup — Velox',
                'user' => Auth::user(),
                'mode' => 'create',
                'formUser' => $data['values'],
                'errors' => $data['errors'],
            ], 'layouts/app');
        }
    }

    public function editUser(string $id): void
    {
        Auth::requireLogin();

        $formUser = $this->findUser((int) $id);
        if (!$formUser) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'User not found.'];
            header('Location: /setup/users');
            exit;
        }

        View::render('setup/user_form', [
            'title' => 'Edit User — Setup — Velox',
            'user' => Auth::user(),
            'mode' => 'edit',
            'formUser' => $formUser,
            'errors' => [],
        ], 'layouts/app');
    }

    public function updateUser(string $id): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $userId = (int) $id;
        $existing = $this->findUser($userId);
        if (!$existing) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'User not found.'];
            header('Location: /setup/users');
            exit;
        }

        $data = $this->validatedUserInput(requirePassword: false, excludeId: $userId);
        if ($data['errors']) {
            $data['values']['id'] = $userId;
            View::render('setup/user_form', [
                'title' => 'Edit User — Setup — Velox',
                'user' => Auth::user(),
                'mode' => 'edit',
                'formUser' => $data['values'],
                'errors' => $data['errors'],
            ], 'layouts/app');
            return;
        }

        try {
            $pdo = Database::connection();
            if ($data['values']['password'] !== '') {
                $stmt = $pdo->prepare(
                    'UPDATE users SET name = :name, email = :email, password_hash = :password_hash WHERE id = :id'
                );
                $stmt->execute([
                    ':name' => $data['values']['name'],
                    ':email' => $data['values']['email'],
                    ':password_hash' => password_hash($data['values']['password'], PASSWORD_DEFAULT),
                    ':id' => $userId,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE users SET name = :name, email = :email WHERE id = :id'
                );
                $stmt->execute([
                    ':name' => $data['values']['name'],
                    ':email' => $data['values']['email'],
                    ':id' => $userId,
                ]);
            }

            $authUser = Auth::user();
            if ($authUser && (int) $authUser['id'] === $userId) {
                $_SESSION['velox_user'] = [
                    'id' => $userId,
                    'name' => $data['values']['name'],
                    'email' => $data['values']['email'],
                ];
            }

            $_SESSION['flash'] = ['type' => 'ok', 'message' => 'User updated successfully.'];
            header('Location: /setup/users');
            exit;
        } catch (\Throwable $e) {
            $data['values']['id'] = $userId;
            $data['errors']['email'] = 'Could not update user. Email may already exist.';
            View::render('setup/user_form', [
                'title' => 'Edit User — Setup — Velox',
                'user' => Auth::user(),
                'mode' => 'edit',
                'formUser' => $data['values'],
                'errors' => $data['errors'],
            ], 'layouts/app');
        }
    }

    public function destroyUser(string $id): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $userId = (int) $id;
        $authUser = Auth::user();
        if ($authUser && (int) $authUser['id'] === $userId) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'You cannot delete your own account while logged in.'];
            header('Location: /setup/users');
            exit;
        }

        $existing = $this->findUser($userId);
        if (!$existing) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'User not found.'];
            header('Location: /setup/users');
            exit;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);

        $_SESSION['flash'] = ['type' => 'ok', 'message' => 'User deleted successfully.'];
        header('Location: /setup/users');
        exit;
    }

    /** @return array{id:int,name:string,email:string}|null */
    private function findUser(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, name, email FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
        ] : null;
    }

    /**
     * @return array{values: array{name:string,email:string,password:string}, errors: array<string,string>}
     */
    private function validatedUserInput(bool $requirePassword, ?int $excludeId = null): array
    {
        $values = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'password' => (string) ($_POST['password'] ?? ''),
        ];
        $errors = [];

        if ($values['name'] === '') {
            $errors['name'] = 'Name is required.';
        }
        if ($values['email'] === '' || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'A valid email is required.';
        }
        if ($requirePassword && strlen($values['password']) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }
        if (!$requirePassword && $values['password'] !== '' && strlen($values['password']) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }

        if ($values['email'] !== '' && empty($errors['email'])) {
            $sql = 'SELECT id FROM users WHERE email = :email';
            $params = [':email' => $values['email']];
            if ($excludeId !== null) {
                $sql .= ' AND id <> :id';
                $params[':id'] = $excludeId;
            }
            $sql .= ' LIMIT 1';
            $stmt = Database::connection()->prepare($sql);
            $stmt->execute($params);
            if ($stmt->fetchColumn()) {
                $errors['email'] = 'This email is already in use.';
            }
        }

        return ['values' => $values, 'errors' => $errors];
    }

    public function configs(): void
    {
        Auth::requireLogin();

        $settings = $this->loadSettings();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        View::render('setup/configs', [
            'title' => 'Configs — Setup — Velox',
            'user' => Auth::user(),
            'settings' => $settings,
            'contents' => $this->contentConfigs(),
            'errors' => [],
            'flash' => $flash,
        ], 'layouts/app');
    }

    public function storeContent(): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $value = trim((string) ($_POST['config_value'] ?? ''));
        if ($value === '') {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Content value is required.'];
            header('Location: /setup/configs');
            exit;
        }

        $value = mb_substr($value, 0, 250);
        $pdo = Database::connection();
        $exists = $pdo->prepare(
            "SELECT ConfigID FROM Configurations WHERE ConfigKey = 'contents' AND ConfigValue = :value LIMIT 1"
        );
        $exists->execute([':value' => $value]);
        if ($exists->fetchColumn()) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'This content already exists.'];
            header('Location: /setup/configs');
            exit;
        }

        $next = (int) $pdo->query(
            "SELECT COALESCE(MAX(SortOrder), 0) + 1 FROM Configurations WHERE ConfigKey = 'contents'"
        )->fetchColumn();

        $stmt = $pdo->prepare(
            "INSERT INTO Configurations (ConfigKey, ConfigValue, SortOrder) VALUES ('contents', :value, :sort)"
        );
        $stmt->execute([':value' => $value, ':sort' => $next]);

        $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Content added.'];
        header('Location: /setup/configs');
        exit;
    }

    public function destroyContent(string $id): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $configId = (int) $id;
        $stmt = Database::connection()->prepare(
            "DELETE FROM Configurations WHERE ConfigID = :id AND ConfigKey = 'contents'"
        );
        $stmt->execute([':id' => $configId]);

        $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Content deleted.'];
        header('Location: /setup/configs');
        exit;
    }

    public function saveConfigs(): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $appName = trim((string) ($_POST['app_name'] ?? ''));
        $supportEmail = trim((string) ($_POST['support_email'] ?? ''));
        $timezone = trim((string) ($_POST['timezone'] ?? 'UTC'));
        $errors = [];

        if ($appName === '') {
            $errors['app_name'] = 'Application name is required.';
        }
        if ($supportEmail !== '' && !filter_var($supportEmail, FILTER_VALIDATE_EMAIL)) {
            $errors['support_email'] = 'Enter a valid support email.';
        }
        if ($timezone === '') {
            $errors['timezone'] = 'Timezone is required.';
        }

        $settings = [
            'app_name' => $appName !== '' ? $appName : 'Velox',
            'support_email' => $supportEmail,
            'timezone' => $timezone !== '' ? $timezone : 'UTC',
        ];

        if ($errors) {
            View::render('setup/configs', [
                'title' => 'Configs — Setup — Velox',
                'user' => Auth::user(),
                'settings' => $settings,
                'contents' => $this->contentConfigs(),
                'errors' => $errors,
                'flash' => null,
            ], 'layouts/app');
            return;
        }

        $this->saveSettings($settings);
        $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Configuration saved.'];
        header('Location: /setup/configs');
        exit;
    }

    public function password(): void
    {
        Auth::requireLogin();

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        View::render('setup/password', [
            'title' => 'Change Password — Setup — Velox',
            'user' => Auth::user(),
            'errors' => [],
            'flash' => $flash,
        ], 'layouts/app');
    }

    public function updatePassword(): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $errors = [];

        if ($current === '') {
            $errors['current_password'] = 'Current password is required.';
        }
        if (strlen($new) < 8) {
            $errors['new_password'] = 'New password must be at least 8 characters.';
        }
        if ($new !== $confirm) {
            $errors['confirm_password'] = 'New password confirmation does not match.';
        }

        $authUser = Auth::user();
        if (!$authUser) {
            header('Location: /login');
            exit;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $authUser['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !password_verify($current, (string) $row['password_hash'])) {
            $errors['current_password'] = 'Current password is incorrect.';
        }

        if ($errors) {
            View::render('setup/password', [
                'title' => 'Change Password — Setup — Velox',
                'user' => Auth::user(),
                'errors' => $errors,
                'flash' => null,
            ], 'layouts/app');
            return;
        }

        $update = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $update->execute([
            ':hash' => password_hash($new, PASSWORD_DEFAULT),
            ':id' => (int) $row['id'],
        ]);

        $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Password updated successfully.'];
        header('Location: /setup/password');
        exit;
    }

    /** @return list<array{ConfigID:int|string,ConfigKey:string,ConfigValue:string,SortOrder:int|string}> */
    private function contentConfigs(): array
    {
        return Database::connection()
            ->query(
                "SELECT ConfigID, ConfigKey, ConfigValue, SortOrder
                 FROM Configurations
                 WHERE ConfigKey = 'contents'
                 ORDER BY SortOrder ASC, ConfigValue ASC"
            )
            ->fetchAll();
    }

    /** @return array{app_name:string,support_email:string,timezone:string} */
    private function loadSettings(): array
    {
        $defaults = [
            'app_name' => (string) ($_ENV['APP_NAME'] ?? 'Velox'),
            'support_email' => '',
            'timezone' => 'UTC',
        ];

        $path = $this->settingsPath();
        if (!is_file($path)) {
            return $defaults;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        return [
            'app_name' => (string) ($decoded['app_name'] ?? $defaults['app_name']),
            'support_email' => (string) ($decoded['support_email'] ?? ''),
            'timezone' => (string) ($decoded['timezone'] ?? 'UTC'),
        ];
    }

    /** @param array{app_name:string,support_email:string,timezone:string} $settings */
    private function saveSettings(array $settings): void
    {
        $dir = dirname($this->settingsPath());
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents(
            $this->settingsPath(),
            json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n"
        );
    }

    private function settingsPath(): string
    {
        return dirname(__DIR__, 2) . '/storage/settings.json';
    }

    private function assertCsrf(): void
    {
        $token = (string) ($_POST['_token'] ?? '');
        $session = (string) ($_SESSION['_csrf'] ?? '');
        if ($token === '' || $session === '' || !hash_equals($session, $token)) {
            http_response_code(419);
            echo 'Invalid CSRF token.';
            exit;
        }
    }
}
