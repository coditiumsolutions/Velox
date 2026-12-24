<?php

declare(strict_types=1);

namespace Velox\Controllers;

use Dompdf\Dompdf;
use Dompdf\Options;
use PDO;
use Throwable;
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
                    (SELECT COUNT(*) FROM CompanyShareholders s WHERE s.CompanyID = c.CompanyID) AS ShareholderCount,
                    (SELECT COUNT(*) FROM CompanyCharges ch WHERE ch.CompanyID = c.CompanyID) AS ChargeCount
             FROM Companies c
             {$where}
             ORDER BY c.CompanyName ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        View::render('reports/index', [
            'title' => 'Reports — Velox',
            'user' => Auth::user(),
            'reports' => $stmt->fetchAll(),
            'q' => $q,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'flash' => $flash,
        ], 'layouts/app');
    }

    public function show(string $id): void
    {
        Auth::requireLogin();

        $data = $this->reportData((int) $id);
        if ($data === null) {
            $this->notFound();
            return;
        }

        View::render('reports/show', $data, 'layouts/print');
    }

    public function pdfPreview(string $id): void
    {
        Auth::requireLogin();

        $company = $this->findCompany((int) $id);
        if (!$company) {
            $this->notFound();
            return;
        }

        View::render('reports/pdf_preview', [
            'title' => 'Search Report PDF — ' . $company['CompanyName'],
            'company' => $company,
        ], 'layouts/print');
    }

    public function pdf(string $id): void
    {
        Auth::requireLogin();

        $data = $this->reportData((int) $id);
        if ($data === null) {
            $this->notFound();
            return;
        }

        try {
            ob_start();
            View::render('reports/pdf', $data, null);
            $html = (string) ob_get_clean();

            $options = new Options();
            $options->set('defaultFont', 'Times');
            $options->set('isRemoteEnabled', false);
            $options->set('isHtml5ParserEnabled', true);
            $options->setChroot(dirname(__DIR__, 2));

            $dompdf = new Dompdf($options);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->render();

            $canvas = $dompdf->getCanvas();
            $canvas->page_text(
                $canvas->get_width() - 90,
                $canvas->get_height() - 24,
                'Page {PAGE_NUM} of {PAGE_COUNT}',
                $dompdf->getFontMetrics()->getFont('Times'),
                8,
                [0, 0, 0]
            );

            $pdf = (string) $dompdf->output();
        } catch (Throwable $e) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            error_log('Report PDF failed for company ' . $id . ': ' . $e->getMessage());
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Could not generate the PDF report. ' . $e->getMessage();
            return;
        }

        $slug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', (string) $data['company']['CompanyName']), '-');
        $filename = 'Search-Report-' . ($slug !== '' ? $slug : $id) . '.pdf';
        $disposition = isset($_GET['download']) ? 'attachment' : 'inline';

        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store');
        echo $pdf;
    }

    public function dateWisePdf(string $id): void
    {
        Auth::requireLogin();

        $data = $this->reportData((int) $id);
        if ($data === null) {
            $this->notFound();
            return;
        }

        $data['title'] = 'Date Wise Report — ' . $data['company']['CompanyName'];
        $data['printedOn'] = date('m/d/Y');

        try {
            ob_start();
            View::render('reports/date-wise', $data, null);
            $html = (string) ob_get_clean();

            $options = new Options();
            $options->set('defaultFont', 'Times');
            $options->set('isRemoteEnabled', false);
            $options->set('isHtml5ParserEnabled', true);
            $options->setChroot(dirname(__DIR__, 2));

            $dompdf = new Dompdf($options);
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->render();

            $canvas = $dompdf->getCanvas();
            $canvas->page_text(
                $canvas->get_width() - 90,
                $canvas->get_height() - 24,
                'Page {PAGE_NUM} of {PAGE_COUNT}',
                $dompdf->getFontMetrics()->getFont('Times'),
                8,
                [0, 0, 0]
            );

            $pdf = (string) $dompdf->output();
        } catch (Throwable $e) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            error_log('Date wise PDF failed for company ' . $id . ': ' . $e->getMessage());
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Could not generate the date wise report. ' . $e->getMessage();
            return;
        }

        $slug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', (string) $data['company']['CompanyName']), '-');
        $filename = 'Date-Wise-Report-' . ($slug !== '' ? $slug : $id) . '.pdf';
        $disposition = isset($_GET['download']) ? 'attachment' : 'inline';

        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store');
        echo $pdf;
    }

    public function bankWisePdf(string $id): void
    {
        Auth::requireLogin();

        $data = $this->reportData((int) $id);
        if ($data === null) {
            $this->notFound();
            return;
        }

        $data['title'] = 'Bank Wise Report — ' . $data['company']['CompanyName'];

        try {
            ob_start();
            View::render('reports/bank-wise', $data, null);
            $html = (string) ob_get_clean();

            $options = new Options();
            $options->set('defaultFont', 'Times');
            $options->set('isRemoteEnabled', false);
            $options->set('isHtml5ParserEnabled', true);
            $options->setChroot(dirname(__DIR__, 2));

            $dompdf = new Dompdf($options);
            $dompdf->setPaper('letter', 'portrait');
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->render();

            $canvas = $dompdf->getCanvas();
            $canvas->page_text(
                $canvas->get_width() - 108,
                $canvas->get_height() - 36,
                'Page {PAGE_NUM} of {PAGE_COUNT}',
                $dompdf->getFontMetrics()->getFont('Times'),
                10,
                [0, 0, 0]
            );

            $pdf = (string) $dompdf->output();
        } catch (Throwable $e) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            error_log('Bank wise PDF failed for company ' . $id . ': ' . $e->getMessage());
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Could not generate the bank wise report. ' . $e->getMessage();
            return;
        }

        $slug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', (string) $data['company']['CompanyName']), '-');
        $filename = 'Bank-Wise-Report-' . ($slug !== '' ? $slug : $id) . '.pdf';
        $disposition = isset($_GET['download']) ? 'attachment' : 'inline';

        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store');
        echo $pdf;
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', [
            'title' => 'Company not found',
            'user' => Auth::user(),
        ], 'layouts/app');
    }

    /** @return array<string, mixed>|null */
    private function reportData(int $companyId): ?array
    {
        $company = $this->findCompany($companyId);
        if (!$company) {
            return null;
        }

        $pdo = Database::connection();

        $directors = $pdo->prepare(
            'SELECT DirectorName, DateOfAppointment, NoOfShares, CNICNumber, Address
             FROM CompanyDirectors
             WHERE CompanyID = :id
             ORDER BY DirectorName ASC'
        );
        $directors->execute([':id' => $companyId]);

        $shareholders = $pdo->prepare(
            'SELECT ShareholderName, NoOfShares
             FROM CompanyShareholders
             WHERE CompanyID = :id
             ORDER BY ShareholderName ASC'
        );
        $shareholders->execute([':id' => $companyId]);

        $charges = $pdo->prepare(
            'SELECT SrNo, DateOfInstrument, DescriptionOfInstrument, DateOfCertificate,
                    Amount, ParticularsOfProperty, PropertyCharges, Remarks, BankType, BankName, DateSatisfied,
                    Form, RankingOfCharge, DescriptionOfSecurities
             FROM CompanyCharges
             WHERE CompanyID = :id
             ORDER BY DateOfInstrument ASC, SrNo ASC'
        );
        $charges->execute([':id' => $companyId]);

        $contents = $pdo->prepare(
            "SELECT cfg.ConfigValue
             FROM CompanyReportContents r
             INNER JOIN Configurations cfg ON cfg.ConfigID = r.ConfigID
             WHERE r.CompanyID = :id AND cfg.ConfigKey = 'contents' AND cfg.IsActive = 1
             ORDER BY cfg.SortOrder ASC, cfg.ConfigValue ASC"
        );
        $contents->execute([':id' => $companyId]);

        $chargeRows = $charges->fetchAll();
        foreach ($chargeRows as &$chargeRow) {
            $storedBank = trim((string) ($chargeRow['BankName'] ?? ''));
            $chargeRow['BankName'] = $storedBank !== '' ? $storedBank : $this->bankName($chargeRow);
            $propertyCharges = trim((string) ($chargeRow['PropertyCharges'] ?? ''));
            if ($propertyCharges !== '') {
                $chargeRow['ParticularsOfProperty'] = $propertyCharges;
            }
        }
        unset($chargeRow);
        $contentValues = array_map(
            static fn(array $row): string => (string) $row['ConfigValue'],
            $contents->fetchAll()
        );

        return [
            'title' => 'Search Report — ' . $company['CompanyName'],
            'company' => $company,
            'directors' => $directors->fetchAll(),
            'shareholders' => $shareholders->fetchAll(),
            'charges' => $chargeRows,
            'contents' => $contentValues,
            'chargeSections' => $this->chargeSections($chargeRows, $contentValues),
            'printedOn' => date('d-m-Y'),
        ];
    }

    /** @return array<string, mixed>|null */
    private function findCompany(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = Database::connection()->prepare('SELECT * FROM Companies WHERE CompanyID = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @param list<array<string, mixed>> $charges
     * @param list<string> $contents
     * @return list<array{title:string,type:string,groups:array<string, list<array<string, mixed>>>}>
     */
    private function chargeSections(array $charges, array $contents): array
    {
        $selected = $contents;
        if (!$selected && $charges) {
            $selected = ['Summary of Charges Date Wise'];
        }

        $sections = [];
        foreach ($selected as $content) {
            $key = strtolower($content);
            if (str_contains($key, 'bank wise')) {
                $sections[] = [
                    'title' => 'SUMMARY OF CHARGES (BANK WISE)',
                    'type' => 'bank',
                    'groups' => $this->groupCharges($charges, static fn(array $charge): string => (string) ($charge['BankName'] ?? 'Unspecified Bank')),
                ];
            } elseif (str_contains($key, 'security wise')) {
                $sections[] = [
                    'title' => 'SUMMARY OF CHARGES (SECURITY WISE)',
                    'type' => 'security',
                    'groups' => $this->groupCharges($charges, function (array $charge): string {
                        $label = trim((string) ($charge['DescriptionOfInstrument'] ?? ''));
                        return $label !== '' ? $label : 'Unspecified security';
                    }),
                ];
            } elseif (str_contains($key, 'date wise')) {
                $sections[] = [
                    'title' => 'SUMMARY OF CHARGES (DATE WISE)',
                    'type' => 'date',
                    'groups' => ['Charges' => $charges],
                ];
            } elseif (str_contains($key, 'joint')) {
                $joint = array_values(array_filter(
                    $charges,
                    static fn(array $charge): bool => strcasecmp((string) ($charge['BankType'] ?? ''), 'Multiple') === 0
                ));
                $sections[] = [
                    'title' => 'SUMMARY OF JOINT CHARGES',
                    'type' => 'date',
                    'groups' => ['Joint charges' => $joint ?: $charges],
                ];
            }
        }

        return $sections;
    }

    /**
     * @param list<array<string, mixed>> $charges
     * @param callable(array<string, mixed>): string $labeler
     * @return array<string, list<array<string, mixed>>>
     */
    private function groupCharges(array $charges, callable $labeler): array
    {
        $groups = [];
        foreach ($charges as $charge) {
            $label = trim($labeler($charge));
            if ($label === '') {
                $label = 'Unspecified';
            }
            $groups[$label][] = $charge;
        }
        ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);

        return $groups;
    }

    /** @param array<string, mixed> $charge */
    private function bankName(array $charge): string
    {
        $text = trim(
            (string) ($charge['ParticularsOfProperty'] ?? '') . ' '
            . (string) ($charge['DescriptionOfInstrument'] ?? '') . ' '
            . (string) ($charge['Remarks'] ?? '')
        );

        if (preg_match('/([A-Z][A-Za-z0-9&.,\'()\/ -]{1,70}(?:Bank|BANK)(?:\s+(?:Limited|Ltd\.?|LIMITED))?)/', $text, $match)) {
            return trim(preg_replace('/\s+/', ' ', $match[1]) ?? $match[1]);
        }

        return 'Unspecified Bank';
    }
}
