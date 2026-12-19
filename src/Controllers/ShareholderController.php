<?php

declare(strict_types=1);

namespace Velox\Controllers;

use PDO;
use Throwable;
use Velox\Auth;
use Velox\Database;
use Velox\View;

final class ShareholderController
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
            $where = 'WHERE s.ShareholderName LIKE :q1
                OR s.CNICNumber LIKE :q2
                OR s.FatherOrHusbandName LIKE :q3
                OR c.CompanyName LIKE :q4
                OR c.RegistrationNo LIKE :q5';
            $like = '%' . $q . '%';
            $params = [
                ':q1' => $like,
                ':q2' => $like,
                ':q3' => $like,
                ':q4' => $like,
                ':q5' => $like,
            ];
        }

        $countStmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM CompanyShareholders s
             INNER JOIN Companies c ON c.CompanyID = s.CompanyID
             {$where}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));

        $stmt = $pdo->prepare(
            "SELECT s.ShareholderID, s.ShareholderName, s.NoOfShares, s.FatherOrHusbandName, s.CNICNumber,
                    c.CompanyID, c.CompanyName, c.RegistrationNo
             FROM CompanyShareholders s
             INNER JOIN Companies c ON c.CompanyID = s.CompanyID
             {$where}
             ORDER BY s.ShareholderName ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        View::render('shareholders/index', [
            'title' => 'Other ShareHolders — Velox',
            'user' => Auth::user(),
            'shareholders' => $stmt->fetchAll(),
            'q' => $q,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'flash' => $flash,
        ], 'layouts/app');
    }

    public function create(): void
    {
        Auth::requireLogin();

        $companyId = (int) ($_GET['company_id'] ?? 0);
        if ($companyId > 0 && !$this->companyExists($companyId)) {
            $companyId = 0;
        }

        View::render('shareholders/form', [
            'title' => 'Add Share Holder — Velox',
            'user' => Auth::user(),
            'mode' => 'create',
            'shareholder' => $this->emptyShareholder($companyId),
            'returnCompanyId' => $companyId,
            'errors' => $companyId > 0 ? [] : ['CompanyID' => 'Add a share holder from a company Other ShareHolders tab.'],
        ], 'layouts/app');
    }

    public function store(): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $returnCompanyId = (int) ($_POST['return_company_id'] ?? $_POST['CompanyID'] ?? 0);
        $data = $this->validatedInput();
        if ($data['errors']) {
            View::render('shareholders/form', [
                'title' => 'Add Share Holder — Velox',
                'user' => Auth::user(),
                'mode' => 'create',
                'shareholder' => $data['values'],
                'returnCompanyId' => $returnCompanyId,
                'errors' => $data['errors'],
            ], 'layouts/app');
            return;
        }

        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare(
                'INSERT INTO CompanyShareholders (
                    CompanyID, ShareholderName, FatherOrHusbandName, CNICNumber, NoOfShares
                 ) VALUES (
                    :CompanyID, :ShareholderName, :FatherOrHusbandName, :CNICNumber, :NoOfShares
                 )'
            );
            $stmt->execute($data['bind']);

            $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Share Holder added successfully.'];
            $companyId = (int) $data['bind'][':CompanyID'];
            header('Location: /companies/' . $companyId . '?tab=shareholders');
            exit;
        } catch (Throwable $e) {
            View::render('shareholders/form', [
                'title' => 'Add Share Holder — Velox',
                'user' => Auth::user(),
                'mode' => 'create',
                'shareholder' => $data['values'],
                'returnCompanyId' => $returnCompanyId,
                'errors' => ['form' => 'Could not add share holder.'],
            ], 'layouts/app');
        }
    }

    public function show(string $id): void
    {
        Auth::requireLogin();

        $shareholder = $this->findShareholder((int) $id);
        if (!$shareholder) {
            $this->notFound();
            return;
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        View::render('shareholders/show', [
            'title' => $shareholder['ShareholderName'] . ' — Velox',
            'user' => Auth::user(),
            'shareholder' => $shareholder,
            'flash' => $flash,
        ], 'layouts/app');
    }

    public function edit(string $id): void
    {
        Auth::requireLogin();

        $shareholder = $this->findShareholder((int) $id);
        if (!$shareholder) {
            $this->notFound();
            return;
        }

        View::render('shareholders/form', [
            'title' => 'Edit Share Holder — Velox',
            'user' => Auth::user(),
            'mode' => 'edit',
            'shareholder' => $shareholder,
            'returnCompanyId' => (int) $shareholder['CompanyID'],
            'errors' => [],
        ], 'layouts/app');
    }

    public function update(string $id): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $shareholderId = (int) $id;
        $existing = $this->findShareholder($shareholderId);
        if (!$existing) {
            $this->notFound();
            return;
        }

        $data = $this->validatedInput();
        if ($data['errors']) {
            $data['values']['ShareholderID'] = $shareholderId;
            $data['values']['CompanyID'] = (int) $existing['CompanyID'];
            View::render('shareholders/form', [
                'title' => 'Edit Share Holder — Velox',
                'user' => Auth::user(),
                'mode' => 'edit',
                'shareholder' => $data['values'],
                'returnCompanyId' => (int) $existing['CompanyID'],
                'errors' => $data['errors'],
            ], 'layouts/app');
            return;
        }

        try {
            $stmt = Database::connection()->prepare(
                'UPDATE CompanyShareholders SET
                    ShareholderName = :ShareholderName,
                    FatherOrHusbandName = :FatherOrHusbandName,
                    CNICNumber = :CNICNumber,
                    NoOfShares = :NoOfShares
                 WHERE ShareholderID = :ShareholderID'
            );
            $stmt->execute([
                ':ShareholderName' => $data['bind'][':ShareholderName'],
                ':FatherOrHusbandName' => $data['bind'][':FatherOrHusbandName'],
                ':CNICNumber' => $data['bind'][':CNICNumber'],
                ':NoOfShares' => $data['bind'][':NoOfShares'],
                ':ShareholderID' => $shareholderId,
            ]);

            $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Share Holder updated successfully.'];
            header('Location: /shareholders/' . $shareholderId);
            exit;
        } catch (Throwable $e) {
            $data['values']['ShareholderID'] = $shareholderId;
            $data['values']['CompanyID'] = (int) $existing['CompanyID'];
            View::render('shareholders/form', [
                'title' => 'Edit Share Holder — Velox',
                'user' => Auth::user(),
                'mode' => 'edit',
                'shareholder' => $data['values'],
                'returnCompanyId' => (int) $existing['CompanyID'],
                'errors' => ['form' => 'Could not update share holder.'],
            ], 'layouts/app');
        }
    }

    public function destroy(string $id): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $shareholderId = (int) $id;
        $existing = $this->findShareholder($shareholderId);
        if (!$existing) {
            $this->notFound();
            return;
        }

        $stmt = Database::connection()->prepare('DELETE FROM CompanyShareholders WHERE ShareholderID = :id');
        $stmt->execute([':id' => $shareholderId]);

        $_SESSION['flash'] = ['type' => 'ok', 'message' => 'ShareHolder deleted successfully.'];
        header('Location: /companies/' . (int) $existing['CompanyID'] . '?tab=shareholders');
        exit;
    }

    /** @return array<string, mixed> */
    private function emptyShareholder(int $companyId): array
    {
        return [
            'ShareholderID' => 0,
            'CompanyID' => $companyId > 0 ? $companyId : '',
            'ShareholderName' => '',
            'FatherOrHusbandName' => '',
            'CNICNumber' => '',
            'NoOfShares' => '',
            'NumberShares' => '',
        ];
    }

    /** @return array<string, mixed>|null */
    private function findShareholder(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = Database::connection()->prepare(
            'SELECT s.*, c.CompanyName, c.RegistrationNo
             FROM CompanyShareholders s
             INNER JOIN Companies c ON c.CompanyID = s.CompanyID
             WHERE s.ShareholderID = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @return array{values: array<string, mixed>, bind: array<string, mixed>, errors: array<string, string>} */
    private function validatedInput(): array
    {
        $sharesRaw = trim((string) ($_POST['NumberShares'] ?? $_POST['NoOfShares'] ?? ''));
        $values = [
            'CompanyID' => trim((string) ($_POST['CompanyID'] ?? '')),
            'ShareholderName' => trim((string) ($_POST['ShareholderName'] ?? '')),
            'FatherOrHusbandName' => trim((string) ($_POST['FatherOrHusbandName'] ?? '')),
            'CNICNumber' => trim((string) ($_POST['CNICNumber'] ?? '')),
            'NoOfShares' => $sharesRaw,
            'NumberShares' => $sharesRaw,
        ];

        $errors = [];
        $companyId = (int) $values['CompanyID'];
        if ($companyId <= 0 || !$this->companyExists($companyId)) {
            $errors['CompanyID'] = 'Add a share holder from a company Other ShareHolders tab.';
        }
        if ($values['ShareholderName'] === '') {
            $errors['ShareholderName'] = 'Share Holder Name is required.';
        }

        $shares = $this->nullableInt($sharesRaw);
        if ($sharesRaw === '') {
            $errors['NoOfShares'] = 'Number of Shares is required.';
        } elseif ($shares === null || $shares < 0) {
            $errors['NoOfShares'] = 'Number of Shares must be a number such as 1000000.';
        }

        $bind = [
            ':CompanyID' => $companyId,
            ':ShareholderName' => mb_substr($values['ShareholderName'], 0, 250),
            ':FatherOrHusbandName' => $this->nullableString($values['FatherOrHusbandName'], 250),
            ':CNICNumber' => $this->nullableString($values['CNICNumber'], 15),
            ':NoOfShares' => $shares ?? 0,
        ];

        return ['values' => $values, 'bind' => $bind, 'errors' => $errors];
    }

    private function companyExists(int $companyId): bool
    {
        $stmt = Database::connection()->prepare('SELECT CompanyID FROM Companies WHERE CompanyID = :id LIMIT 1');
        $stmt->execute([':id' => $companyId]);

        return (bool) $stmt->fetchColumn();
    }

    private function nullableString(string $value, int $max): ?string
    {
        $value = trim($value);
        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private function nullableDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $dt = \DateTime::createFromFormat('Y-m-d', $value);
        return $dt ? $dt->format('Y-m-d') : null;
    }

    private function nullableInt(string $value): ?int
    {
        $value = str_replace([',', ' '], '', trim($value));
        if ($value === '' || !is_numeric($value)) {
            return null;
        }
        return (int) $value;
    }

    private function assertCsrf(): void
    {
        $token = (string) ($_POST['_token'] ?? '');
        if ($token === '' || !hash_equals((string) ($_SESSION['_csrf'] ?? ''), $token)) {
            http_response_code(419);
            echo 'Invalid session token.';
            exit;
        }
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', [
            'title' => 'ShareHolder not found',
            'user' => Auth::user(),
        ], 'layouts/app');
    }
}
