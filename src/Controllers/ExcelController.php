<?php

declare(strict_types=1);

namespace Velox\Controllers;

use Velox\Auth;
use Velox\Database;
use Velox\Excel\CompanyImporter;
use Velox\View;
use RuntimeException;
use Throwable;

final class ExcelController
{
    public function index(): void
    {
        Auth::requireLogin();

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $importResult = $_SESSION['import_result'] ?? null;
        unset($_SESSION['import_result']);

        View::render('excel/index', [
            'title' => 'Excel — Velox',
            'user' => Auth::user(),
            'flash' => $flash,
            'importResult' => $importResult,
        ], 'layouts/app');
    }

    public function template(): void
    {
        Auth::requireLogin();

        $filename = 'velox_companies_template.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');

        $out = fopen('php://output', 'wb');
        if ($out === false) {
            http_response_code(500);
            echo 'Could not generate template.';
            exit;
        }

        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'Registration No',
            'Name of Company',
            'Registered Office',
            'Province',
            'Date Incorporated',
            'Paid Up Shares',
            'Authorized Capital',
            'Number of Shares',
            'Share',
            'Paid Up Capital',
            'Share Paid-up',
            'Line of Business',
            'Chief Executive',
            'Company Secretary',
            'Auditor',
            'Legal Advisor',
        ]);
        fputcsv($out, [
            '00000126',
            'Example Company Ltd',
            'Plot 1, Main Road, Islamabad',
            'Islamabad Capital Territory',
            '01/18/2006',
            '1000',
            '5000000',
            '50000',
            '10',
            '100000',
            '10',
            'Trading',
            'Jane Doe',
            'John Smith',
            'Audit Firm',
            'Legal Firm',
        ]);
        fclose($out);
        exit;
    }

    public function upload(): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        if (!isset($_FILES['excel_file']) || !is_array($_FILES['excel_file'])) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Please choose an Excel or CSV file to upload.'];
            header('Location: /excel');
            exit;
        }

        $file = $_FILES['excel_file'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Upload failed. Please try again.'];
            header('Location: /excel');
            exit;
        }

        $original = (string) ($file['name'] ?? 'upload');
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Only .xlsx and .csv files are supported.'];
            header('Location: /excel');
            exit;
        }

        if (($file['size'] ?? 0) > 8 * 1024 * 1024) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'File is too large (max 8 MB).'];
            header('Location: /excel');
            exit;
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid upload.'];
            header('Location: /excel');
            exit;
        }

        $stored = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'velox_upload_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($tmp, $stored)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Could not store uploaded file.'];
            header('Location: /excel');
            exit;
        }

        try {
            $result = (new CompanyImporter())->importFile(Database::connection(), $stored);
            $_SESSION['import_result'] = $result;
            $_SESSION['flash'] = [
                'type' => 'ok',
                'message' => sprintf(
                    'Import finished: %d added, %d updated, %d skipped.',
                    $result['imported'],
                    $result['updated'],
                    $result['skipped']
                ),
            ];
        } catch (Throwable $e) {
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'Import failed. Check the file format and try again.',
            ];
        } finally {
            if (is_file($stored)) {
                @unlink($stored);
            }
        }

        header('Location: /excel');
        exit;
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
