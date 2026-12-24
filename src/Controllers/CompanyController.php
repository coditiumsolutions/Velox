<?php

declare(strict_types=1);

namespace Velox\Controllers;

use Velox\Auth;
use Velox\Database;
use Velox\View;
use PDO;
use Throwable;

final class CompanyController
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
            $where = 'WHERE CompanyName LIKE :q1 OR RegistrationNo LIKE :q2 OR RegisteredAddress LIKE :q3';
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM Companies {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));

        $stmt = $pdo->prepare(
            "SELECT CompanyID, RegistrationNo, CompanyName, RegisteredAddress,
                    DateOfIncorporation, AuthorizedCapital, PaidUpCapital, SharesIssued
             FROM Companies
             {$where}
             ORDER BY CompanyName ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);
        $companies = $stmt->fetchAll();

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        View::render('companies/index', [
            'title' => 'Companies — Velox',
            'user' => Auth::user(),
            'companies' => $companies,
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

        View::render('companies/form', [
            'title' => 'New Company — Velox',
            'user' => Auth::user(),
            'mode' => 'create',
            'company' => $this->emptyCompany(),
            'errors' => [],
        ], 'layouts/app');
    }

    public function store(): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $data = $this->validatedInput();
        if ($data['errors']) {
            View::render('companies/form', [
                'title' => 'New Company — Velox',
                'user' => Auth::user(),
                'mode' => 'create',
                'company' => $data['values'],
                'errors' => $data['errors'],
            ], 'layouts/app');
            return;
        }

        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare(
                'INSERT INTO Companies (
                    RegistrationNo, CompanyName, RegisteredAddress, Province, DateOfIncorporation,
                    NatureOfBusiness, TotalShares, ParValue, AuthorizedCapital,
                    SharesIssued, PaidUpCapital, SharePaidUp, AuditorName, LegalAdvisor,
                    CEO, CompanySecretary, LatestFormADate, LatestForm29Date
                ) VALUES (
                    :RegistrationNo, :CompanyName, :RegisteredAddress, :Province, :DateOfIncorporation,
                    :NatureOfBusiness, :TotalShares, :ParValue, :AuthorizedCapital,
                    :SharesIssued, :PaidUpCapital, :SharePaidUp, :AuditorName, :LegalAdvisor,
                    :CEO, :CompanySecretary, :LatestFormADate, :LatestForm29Date
                )'
            );
            $stmt->execute($data['bind']);
            $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Company created successfully.'];
            header('Location: /companies/' . (int) $pdo->lastInsertId());
            exit;
        } catch (Throwable $e) {
            $errors = ['form' => 'Could not save company. Registration number may already exist.'];
            View::render('companies/form', [
                'title' => 'New Company — Velox',
                'user' => Auth::user(),
                'mode' => 'create',
                'company' => $data['values'],
                'errors' => $errors,
            ], 'layouts/app');
        }
    }

    public function show(string $id): void
    {
        Auth::requireLogin();

        $company = $this->findCompany((int) $id);
        if (!$company) {
            $this->notFound();
            return;
        }

        $pdo = Database::connection();
        $directors = $pdo->prepare(
            'SELECT * FROM CompanyDirectors WHERE CompanyID = :id ORDER BY DirectorName ASC'
        );
        $directors->execute([':id' => (int) $id]);

        $charges = $pdo->prepare(
            'SELECT * FROM CompanyCharges WHERE CompanyID = :id ORDER BY SrNo ASC'
        );
        $charges->execute([':id' => (int) $id]);

        $shareholders = $pdo->prepare(
            'SELECT * FROM CompanyShareholders WHERE CompanyID = :id ORDER BY ShareholderName ASC'
        );
        $shareholders->execute([':id' => (int) $id]);

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        View::render('companies/show', [
            'title' => $company['CompanyName'] . ' — Velox',
            'user' => Auth::user(),
            'company' => $company,
            'directors' => $directors->fetchAll(),
            'charges' => $charges->fetchAll(),
            'shareholders' => $shareholders->fetchAll(),
            'contentOptions' => $this->contentOptions(),
            'selectedContentIds' => $this->selectedContentIds((int) $id),
            'flash' => $flash,
        ], 'layouts/app');
    }

    public function saveContextReport(string $id): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $companyId = (int) $id;
        $company = $this->findCompany($companyId);
        if (!$company) {
            $this->notFound();
            return;
        }

        $posted = $_POST['contents'] ?? [];
        if (!is_array($posted)) {
            $posted = [];
        }

        $allowed = [];
        foreach ($this->contentOptions() as $option) {
            $allowed[(int) $option['ConfigID']] = true;
        }

        $selected = [];
        foreach ($posted as $configId) {
            $configId = (int) $configId;
            if ($configId > 0 && isset($allowed[$configId])) {
                $selected[$configId] = $configId;
            }
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $delete = $pdo->prepare('DELETE FROM CompanyReportContents WHERE CompanyID = :id');
            $delete->execute([':id' => $companyId]);

            if ($selected) {
                $insert = $pdo->prepare(
                    'INSERT INTO CompanyReportContents (CompanyID, ConfigID) VALUES (:company_id, :config_id)'
                );
                foreach ($selected as $configId) {
                    $insert->execute([
                        ':company_id' => $companyId,
                        ':config_id' => $configId,
                    ]);
                }
            }

            $remarks = trim((string) ($_POST['ChargeRemarks'] ?? ''));
            $updateRemarks = $pdo->prepare('UPDATE Companies SET ChargeRemarks = :remarks WHERE CompanyID = :id');
            $updateRemarks->execute([
                ':remarks' => $remarks !== '' ? $remarks : null,
                ':id' => $companyId,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Could not save content report.'];
            header('Location: /companies/' . $companyId . '?tab=contentreport');
            exit;
        }

        $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Content report saved.'];
        header('Location: /companies/' . $companyId . '?tab=contentreport');
        exit;
    }

    public function edit(string $id): void
    {
        Auth::requireLogin();

        $company = $this->findCompany((int) $id);
        if (!$company) {
            $this->notFound();
            return;
        }

        View::render('companies/form', [
            'title' => 'Edit Company — Velox',
            'user' => Auth::user(),
            'mode' => 'edit',
            'company' => $company,
            'errors' => [],
        ], 'layouts/app');
    }

    public function update(string $id): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $companyId = (int) $id;
        $existing = $this->findCompany($companyId);
        if (!$existing) {
            $this->notFound();
            return;
        }

        $data = $this->validatedInput();
        if ($data['errors']) {
            $data['values']['CompanyID'] = $companyId;
            View::render('companies/form', [
                'title' => 'Edit Company — Velox',
                'user' => Auth::user(),
                'mode' => 'edit',
                'company' => $data['values'],
                'errors' => $data['errors'],
            ], 'layouts/app');
            return;
        }

        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare(
                'UPDATE Companies SET
                    RegistrationNo = :RegistrationNo,
                    CompanyName = :CompanyName,
                    RegisteredAddress = :RegisteredAddress,
                    Province = :Province,
                    DateOfIncorporation = :DateOfIncorporation,
                    NatureOfBusiness = :NatureOfBusiness,
                    TotalShares = :TotalShares,
                    ParValue = :ParValue,
                    AuthorizedCapital = :AuthorizedCapital,
                    SharesIssued = :SharesIssued,
                    PaidUpCapital = :PaidUpCapital,
                    SharePaidUp = :SharePaidUp,
                    AuditorName = :AuditorName,
                    LegalAdvisor = :LegalAdvisor,
                    CEO = :CEO,
                    CompanySecretary = :CompanySecretary,
                    LatestFormADate = :LatestFormADate,
                    LatestForm29Date = :LatestForm29Date
                 WHERE CompanyID = :CompanyID'
            );
            $bind = $data['bind'];
            $bind[':CompanyID'] = $companyId;
            $stmt->execute($bind);
            $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Company updated successfully.'];
            header('Location: /companies/' . $companyId);
            exit;
        } catch (Throwable $e) {
            $data['values']['CompanyID'] = $companyId;
            View::render('companies/form', [
                'title' => 'Edit Company — Velox',
                'user' => Auth::user(),
                'mode' => 'edit',
                'company' => $data['values'],
                'errors' => ['form' => 'Could not update company. Registration number may already exist.'],
            ], 'layouts/app');
        }
    }

    public function destroy(string $id): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $companyId = (int) $id;
        $existing = $this->findCompany($companyId);
        if (!$existing) {
            $this->notFound();
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM Companies WHERE CompanyID = :id');
        $stmt->execute([':id' => $companyId]);

        $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Company deleted successfully.'];
        header('Location: /companies');
        exit;
    }

    /** @return array<string, mixed> */
    private function emptyCompany(): array
    {
        return [
            'RegistrationNo' => '',
            'CompanyName' => '',
            'RegisteredAddress' => '',
            'Province' => '',
            'DateOfIncorporation' => '',
            'NatureOfBusiness' => '',
            'TotalShares' => '',
            'ParValue' => '',
            'AuthorizedCapital' => '',
            'SharesIssued' => '',
            'PaidUpCapital' => '',
            'SharePaidUp' => '',
            'AuditorName' => '',
            'LegalAdvisor' => '',
            'CEO' => '',
            'CompanySecretary' => '',
            'LatestFormADate' => '',
            'LatestForm29Date' => '',
        ];
    }

    /** @return array{values: array<string, mixed>, bind: array<string, mixed>, errors: array<string, string>} */
    private function validatedInput(): array
    {
        $values = [
            'RegistrationNo' => trim((string) ($_POST['RegistrationNo'] ?? '')),
            'CompanyName' => trim((string) ($_POST['CompanyName'] ?? '')),
            'RegisteredAddress' => trim((string) ($_POST['RegisteredAddress'] ?? '')),
            'Province' => trim((string) ($_POST['Province'] ?? '')),
            'DateOfIncorporation' => trim((string) ($_POST['DateOfIncorporation'] ?? '')),
            'NatureOfBusiness' => trim((string) ($_POST['NatureOfBusiness'] ?? '')),
            'TotalShares' => trim((string) ($_POST['TotalShares'] ?? '')),
            'ParValue' => trim((string) ($_POST['ParValue'] ?? '')),
            'AuthorizedCapital' => trim((string) ($_POST['AuthorizedCapital'] ?? '')),
            'SharesIssued' => trim((string) ($_POST['SharesIssued'] ?? '')),
            'PaidUpCapital' => trim((string) ($_POST['PaidUpCapital'] ?? '')),
            'SharePaidUp' => trim((string) ($_POST['SharePaidUp'] ?? '')),
            'AuditorName' => trim((string) ($_POST['AuditorName'] ?? '')),
            'LegalAdvisor' => trim((string) ($_POST['LegalAdvisor'] ?? '')),
            'CEO' => trim((string) ($_POST['CEO'] ?? '')),
            'CompanySecretary' => trim((string) ($_POST['CompanySecretary'] ?? '')),
            'LatestFormADate' => trim((string) ($_POST['LatestFormADate'] ?? '')),
            'LatestForm29Date' => trim((string) ($_POST['LatestForm29Date'] ?? '')),
        ];

        $errors = [];
        if ($values['RegistrationNo'] === '') {
            $errors['RegistrationNo'] = 'Registration number is required.';
        }
        if ($values['CompanyName'] === '') {
            $errors['CompanyName'] = 'Name of company is required.';
        }
        if ($values['RegisteredAddress'] === '') {
            $errors['RegisteredAddress'] = 'Registered office is required.';
        }

        $bind = [
            ':RegistrationNo' => mb_substr($values['RegistrationNo'], 0, 30),
            ':CompanyName' => mb_substr($values['CompanyName'], 0, 250),
            ':RegisteredAddress' => mb_substr($values['RegisteredAddress'], 0, 500),
            ':Province' => $this->nullableString($values['Province'], 120),
            ':DateOfIncorporation' => $this->nullableDate($values['DateOfIncorporation']),
            ':NatureOfBusiness' => $this->nullableString($values['NatureOfBusiness'], 250),
            ':TotalShares' => $this->nullableInt($values['TotalShares']),
            ':ParValue' => $this->nullableDecimal($values['ParValue']),
            ':AuthorizedCapital' => $this->nullableDecimal($values['AuthorizedCapital']),
            ':SharesIssued' => $this->nullableInt($values['SharesIssued']),
            ':PaidUpCapital' => $this->nullableDecimal($values['PaidUpCapital']),
            ':SharePaidUp' => $this->nullableDecimal($values['SharePaidUp']),
            ':AuditorName' => $this->nullableString($values['AuditorName'], 250),
            ':LegalAdvisor' => $this->nullableString($values['LegalAdvisor'], 250),
            ':CEO' => $this->nullableString($values['CEO'], 250),
            ':CompanySecretary' => $this->nullableString($values['CompanySecretary'], 250),
            ':LatestFormADate' => $this->nullableDate($values['LatestFormADate']),
            ':LatestForm29Date' => $this->nullableDate($values['LatestForm29Date']),
        ];

        return ['values' => $values, 'bind' => $bind, 'errors' => $errors];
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

    private function nullableDecimal(string $value): ?string
    {
        $value = str_replace([',', ' '], '', trim($value));
        if ($value === '' || !is_numeric($value)) {
            return null;
        }
        return number_format((float) $value, 2, '.', '');
    }

    /** @return list<array{ConfigID:int|string,ConfigValue:string}> */
    private function contentOptions(): array
    {
        return Database::connection()
            ->query(
                "SELECT ConfigID, ConfigValue
                 FROM Configurations
                 WHERE ConfigKey = 'contents' AND IsActive = 1
                 ORDER BY SortOrder ASC, ConfigValue ASC"
            )
            ->fetchAll();
    }

    /** @return list<int> */
    private function selectedContentIds(int $companyId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT ConfigID FROM CompanyReportContents WHERE CompanyID = :id'
        );
        $stmt->execute([':id' => $companyId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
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
            'title' => 'Company not found',
            'user' => Auth::user(),
        ], 'layouts/app');
    }
}
