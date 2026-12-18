<?php

declare(strict_types=1);

namespace Velox\Controllers;

use Velox\Auth;
use Velox\View;

final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            header('Location: /dashboard');
            exit;
        }

        View::render('auth/login', $this->loginViewData(), 'layouts/public');
    }

    public function login(): void
    {
        if (Auth::check()) {
            header('Location: /dashboard');
            exit;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $token = (string) ($_POST['_token'] ?? '');

        if ($token === '' || !hash_equals((string) ($_SESSION['_csrf'] ?? ''), $token)) {
            View::render('auth/login', $this->loginViewData(
                'Invalid session. Please try again.',
                $email,
                $password
            ), 'layouts/public');
            return;
        }

        try {
            $ok = Auth::attempt($email, $password);
        } catch (\Throwable $e) {
            View::render('auth/login', $this->loginViewData(
                'Database temporarily unavailable. Please try again.',
                $email,
                $password
            ), 'layouts/public');
            return;
        }

        if (!$ok) {
            View::render('auth/login', $this->loginViewData(
                'Incorrect email or password.',
                $email,
                $password
            ), 'layouts/public');
            return;
        }

        header('Location: /dashboard');
        exit;
    }

    /** @return array{title:string,error:?string,email:string,password:string,devPrefill:bool} */
    private function loginViewData(?string $error = null, ?string $email = null, ?string $password = null): array
    {
        $devEmail = trim((string) ($_ENV['DEV_LOGIN_EMAIL'] ?? ''));
        $devPassword = (string) ($_ENV['DEV_LOGIN_PASSWORD'] ?? '');
        $devPrefill = $this->isDevPrefillEnabled() && $devEmail !== '' && $devPassword !== '';

        return [
            'title' => 'Staff Login — Velox',
            'error' => $error,
            'email' => $email ?? ($devPrefill ? $devEmail : ''),
            'password' => $password ?? ($devPrefill ? $devPassword : ''),
            'devPrefill' => $devPrefill,
        ];
    }

    private function isDevPrefillEnabled(): bool
    {
        $env = strtolower((string) ($_ENV['APP_ENV'] ?? 'local'));
        $debug = filter_var($_ENV['APP_DEBUG'] ?? true, FILTER_VALIDATE_BOOLEAN);

        return $debug || in_array($env, ['local', 'development', 'dev'], true);
    }

    public function logout(): void
    {
        Auth::logout();
        header('Location: /login');
        exit;
    }
}
