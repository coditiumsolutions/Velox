<?php

declare(strict_types=1);

namespace Velox\Controllers;

use Velox\Auth;
use Velox\Database;
use Velox\View;

final class ChargeController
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
            $where = 'WHERE ch.DescriptionOfInstrument LIKE :q1
                OR ch.ParticularsOfProperty LIKE :q2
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
             FROM CompanyCharges ch
             INNER JOIN Companies c ON c.CompanyID = ch.CompanyID
             {$where}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));

        $stmt = $pdo->prepare(
            "SELECT ch.ChargeID, ch.SrNo, ch.DateOfInstrument, ch.DescriptionOfInstrument,
                    ch.DateOfCertificate, ch.Amount, ch.BankType, ch.ParticularsOfProperty,
                    c.CompanyID, c.CompanyName, c.RegistrationNo
             FROM CompanyCharges ch
             INNER JOIN Companies c ON c.CompanyID = ch.CompanyID
             {$where}
             ORDER BY c.CompanyName ASC, ch.SrNo ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        View::render('charges/index', [
            'title' => 'Charges — Velox',
            'user' => Auth::user(),
            'charges' => $stmt->fetchAll(),
            'q' => $q,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ], 'layouts/app');
    }
}
