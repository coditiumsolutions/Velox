<?php

declare(strict_types=1);

namespace Velox\Controllers;

use Velox\Auth;
use Velox\Database;
use Velox\View;

final class DirectorController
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
            $where = 'WHERE d.DirectorName LIKE :q1
                OR d.CNICNumber LIKE :q2
                OR c.CompanyName LIKE :q3
                OR c.RegistrationNo LIKE :q4';
            $like = '%' . $q . '%';
            $params = [
                ':q1' => $like,
                ':q2' => $like,
                ':q3' => $like,
                ':q4' => $like,
            ];
        }

        $countStmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM CompanyDirectors d
             INNER JOIN Companies c ON c.CompanyID = d.CompanyID
             {$where}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));

        $stmt = $pdo->prepare(
            "SELECT d.DirectorID, d.DirectorName, d.Address, d.NoOfShares, d.DirectorType,
                    d.DateOfAppointment, d.DateOfResignation, d.CNICNumber,
                    c.CompanyID, c.CompanyName, c.RegistrationNo
             FROM CompanyDirectors d
             INNER JOIN Companies c ON c.CompanyID = d.CompanyID
             {$where}
             ORDER BY d.DirectorName ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        View::render('directors/index', [
            'title' => 'Directors — Velox',
            'user' => Auth::user(),
            'directors' => $stmt->fetchAll(),
            'q' => $q,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ], 'layouts/app');
    }
}
