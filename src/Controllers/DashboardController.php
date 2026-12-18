<?php

declare(strict_types=1);

namespace Velox\Controllers;

use Velox\Auth;
use Velox\Database;
use Velox\View;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireLogin();

        $pdo = Database::connection();
        $stats = [
            'companies' => (int) $pdo->query('SELECT COUNT(*) FROM Companies')->fetchColumn(),
            'directors' => (int) $pdo->query('SELECT COUNT(*) FROM CompanyDirectors')->fetchColumn(),
            'charges' => (int) $pdo->query('SELECT COUNT(*) FROM CompanyCharges')->fetchColumn(),
            'banks' => (int) $pdo->query('SELECT COUNT(*) FROM Banks')->fetchColumn(),
        ];

        View::render('dashboard/index', [
            'title' => 'Dashboard — Velox',
            'user' => Auth::user(),
            'stats' => $stats,
        ], 'layouts/app');
    }
}
