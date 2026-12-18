<?php

declare(strict_types=1);

namespace Velox\Controllers;

use Velox\Auth;
use Velox\View;

final class HomeController
{
    public function index(): void
    {
        if (Auth::check()) {
            header('Location: /dashboard');
            exit;
        }

        $app = require dirname(__DIR__, 2) . '/config/app.php';

        View::render('home', [
            'title' => $app['name'] . ' — Audit & Company Secretarial',
            'app' => $app,
        ], 'layouts/public');
    }
}
