<?php

declare(strict_types=1);

namespace Velox\Controllers;

use Velox\Auth;
use Velox\Database;
use Velox\View;

final class ReportController
{
    public function index(): void
    {
        Auth::requireLogin();

        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 25;
        $offset = ($page - 1) * $perPage;

        $pdo = Database::connection();
        $params = [];
        $where = '';

        if ($q !== '') {
            $where = 'WHERE c.CompanyName LIKE :q1 OR c.RegistrationNo LIKE :q2';
            $like = '%' . $q . '%';
            $params = [':q1' => $like, ':q2' => $like];
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM Companies c {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));

        $stmt = $pdo->prepare(
            "SELECT c.CompanyID, c.CompanyName, c.RegistrationNo, c.DateOfIncorporation,
                    c.AuthorizedCapital, c.PaidUpCapital, c.AuditorName,
                    c.LatestFormADate, c.LatestForm29Date,
                    (SELECT COUNT(*) FROM CompanyDirectors d WHERE d.CompanyID = c.CompanyID) AS DirectorCount,
                    (SELECT COUNT(*) FROM CompanyCharges ch WHERE ch.CompanyID = c.CompanyID) AS ChargeCount
             FROM Companies c
             {$where}
             ORDER BY c.CompanyName ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        View::render('reports/index', [
            'title' => 'Reports — Velox',
            'user' => Auth::user(),
            'reports' => $stmt->fetchAll(),
            'q' => $q,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ], 'layouts/app');
    }
}
