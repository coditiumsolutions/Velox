<?php

declare(strict_types=1);

namespace Velox\Controllers;

use Velox\Auth;
use Velox\Database;
use Velox\View;
use PDO;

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

        $charts = [
            'overview' => [
                'labels' => ['Companies', 'Directors', 'Charges', 'Banks'],
                'values' => [
                    $stats['companies'],
                    $stats['directors'],
                    $stats['charges'],
                    $stats['banks'],
                ],
            ],
            'topDirectors' => $this->fetchNamedCounts(
                $pdo,
                'SELECT c.CompanyName AS label, COUNT(d.DirectorID) AS value
                 FROM Companies c
                 INNER JOIN CompanyDirectors d ON d.CompanyID = c.CompanyID
                 GROUP BY c.CompanyID, c.CompanyName
                 ORDER BY value DESC
                 LIMIT 8'
            ),
            'topCharges' => $this->fetchNamedCounts(
                $pdo,
                'SELECT c.CompanyName AS label, COUNT(ch.ChargeID) AS value
                 FROM Companies c
                 INNER JOIN CompanyCharges ch ON ch.CompanyID = c.CompanyID
                 GROUP BY c.CompanyID, c.CompanyName
                 ORDER BY value DESC
                 LIMIT 8'
            ),
            'incorporationYears' => $this->fetchNamedCounts(
                $pdo,
                'SELECT YEAR(DateOfIncorporation) AS label, COUNT(*) AS value
                 FROM Companies
                 WHERE DateOfIncorporation IS NOT NULL
                 GROUP BY YEAR(DateOfIncorporation)
                 ORDER BY label ASC
                 LIMIT 20'
            ),
        ];

        View::render('dashboard/index', [
            'title' => 'Dashboard — Velox',
            'user' => Auth::user(),
            'stats' => $stats,
            'charts' => $charts,
        ], 'layouts/app');
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function fetchNamedCounts(PDO $pdo, string $sql): array
    {
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $labels = [];
        $values = [];

        foreach ($rows as $row) {
            $labels[] = (string) $row['label'];
            $values[] = (int) $row['value'];
        }

        return ['labels' => $labels, 'values' => $values];
    }
}
