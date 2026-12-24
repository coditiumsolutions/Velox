<?php

declare(strict_types=1);

namespace Velox\Controllers;

use PDO;
use Throwable;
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
                OR ch.PropertyCharges LIKE :q3
                OR ch.BankName LIKE :q4
                OR c.CompanyName LIKE :q5
                OR c.RegistrationNo LIKE :q6';
            $like = '%' . $q . '%';
            $params = [
                ':q1' => $like,
                ':q2' => $like,
                ':q3' => $like,
                ':q4' => $like,
                ':q5' => $like,
                ':q6' => $like,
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
                    ch.DateOfCertificate, ch.Amount, ch.BankName, ch.BankType, ch.ParticularsOfProperty,
                    ch.PropertyCharges, c.CompanyID, c.CompanyName, c.RegistrationNo
             FROM CompanyCharges ch
             INNER JOIN Companies c ON c.CompanyID = ch.CompanyID
             {$where}
             ORDER BY c.CompanyName ASC, ch.SrNo ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        View::render('charges/index', [
            'title' => 'Charges — Velox',
            'user' => Auth::user(),
            'charges' => $stmt->fetchAll(),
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

        $charge = $this->emptyCharge($companyId);
        if ($companyId > 0) {
            $charge['SrNo'] = (string) $this->nextSrNo($companyId);
        }

        View::render('charges/form', [
            'title' => 'Add Charge — Velox',
            'user' => Auth::user(),
            'mode' => 'create',
            'charge' => $charge,
            'companies' => [],
            'returnCompanyId' => $companyId,
            'errors' => $companyId > 0 ? [] : ['CompanyID' => 'Add a charge from a company Charges tab.'],
        ], 'layouts/app');
    }

    public function store(): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $returnCompanyId = (int) ($_POST['return_company_id'] ?? $_POST['CompanyID'] ?? 0);
        $data = $this->validatedInput(null, $returnCompanyId > 0 ? $returnCompanyId : null);
        if ($data['errors']) {
            View::render('charges/form', [
                'title' => 'Add Charge — Velox',
                'user' => Auth::user(),
                'mode' => 'create',
                'charge' => $data['values'],
                'companies' => [],
                'returnCompanyId' => $returnCompanyId,
                'errors' => $data['errors'],
            ], 'layouts/app');
            return;
        }

        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare(
                'INSERT INTO CompanyCharges (
                    CompanyID, SrNo,
                    DateOfInstrument, DateOfCertificate, BankName, Amount,
                    DateSatisfied, Remarks, PropertyCharges
                 ) VALUES (
                    :CompanyID, :SrNo,
                    :DateOfInstrument, :DateOfCertificate, :BankName, :Amount,
                    :DateSatisfied, :Remarks, :PropertyCharges
                 )'
            );
            $stmt->execute($data['bind']);

            $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Charge added successfully.'];
            $companyId = (int) $data['bind'][':CompanyID'];
            header('Location: /companies/' . $companyId . '?tab=charges');
            exit;
        } catch (Throwable $e) {
            View::render('charges/form', [
                'title' => 'Add Charge — Velox',
                'user' => Auth::user(),
                'mode' => 'create',
                'charge' => $data['values'],
                'companies' => [],
                'returnCompanyId' => $returnCompanyId,
                'errors' => ['form' => 'Could not add charge.'],
            ], 'layouts/app');
        }
    }

    public function show(string $id): void
    {
        Auth::requireLogin();

        $charge = $this->findCharge((int) $id);
        if (!$charge) {
            $this->notFound();
            return;
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        View::render('charges/show', [
            'title' => 'Charge ' . $charge['SrNo'] . ' — Velox',
            'user' => Auth::user(),
            'charge' => $charge,
            'flash' => $flash,
        ], 'layouts/app');
    }

    public function edit(string $id): void
    {
        Auth::requireLogin();

        $charge = $this->findCharge((int) $id);
        if (!$charge) {
            $this->notFound();
            return;
        }

        View::render('charges/form', [
            'title' => 'Edit Charge — Velox',
            'user' => Auth::user(),
            'mode' => 'edit',
            'charge' => $charge,
            'companies' => $this->companyOptions(),
            'returnCompanyId' => 0,
            'errors' => [],
        ], 'layouts/app');
    }

    public function update(string $id): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $chargeId = (int) $id;
        $existing = $this->findCharge($chargeId);
        if (!$existing) {
            $this->notFound();
            return;
        }

        $data = $this->validatedInput($chargeId);
        if ($data['errors']) {
            $data['values']['ChargeID'] = $chargeId;
            View::render('charges/form', [
                'title' => 'Edit Charge — Velox',
                'user' => Auth::user(),
                'mode' => 'edit',
                'charge' => $data['values'],
                'companies' => $this->companyOptions(),
                'returnCompanyId' => 0,
                'errors' => $data['errors'],
            ], 'layouts/app');
            return;
        }

        try {
            $stmt = Database::connection()->prepare(
                'UPDATE CompanyCharges SET
                    CompanyID = :CompanyID,
                    SrNo = :SrNo,
                    DateOfInstrument = :DateOfInstrument,
                    DateOfCertificate = :DateOfCertificate,
                    BankName = :BankName,
                    Amount = :Amount,
                    DateSatisfied = :DateSatisfied,
                    Remarks = :Remarks,
                    PropertyCharges = :PropertyCharges
                 WHERE ChargeID = :ChargeID'
            );
            $bind = $data['bind'];
            $bind[':ChargeID'] = $chargeId;
            $stmt->execute($bind);

            $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Charge updated successfully.'];
            header('Location: /charges/' . $chargeId);
            exit;
        } catch (Throwable $e) {
            $data['values']['ChargeID'] = $chargeId;
            View::render('charges/form', [
                'title' => 'Edit Charge — Velox',
                'user' => Auth::user(),
                'mode' => 'edit',
                'charge' => $data['values'],
                'companies' => $this->companyOptions(),
                'returnCompanyId' => 0,
                'errors' => ['form' => 'Could not update charge.'],
            ], 'layouts/app');
        }
    }

    public function destroy(string $id): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $chargeId = (int) $id;
        $existing = $this->findCharge($chargeId);
        if (!$existing) {
            $this->notFound();
            return;
        }

        $stmt = Database::connection()->prepare('DELETE FROM CompanyCharges WHERE ChargeID = :id');
        $stmt->execute([':id' => $chargeId]);

        $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Charge deleted successfully.'];
        header('Location: /companies/' . (int) $existing['CompanyID'] . '?tab=charges');
        exit;
    }

    /** @return array<string, mixed> */
    private function emptyCharge(int $companyId): array
    {
        return [
            'ChargeID' => 0,
            'CompanyID' => $companyId > 0 ? $companyId : '',
            'SrNo' => '',
            'DateOfInstrument' => '',
            'DateOfCertificate' => '',
            'BankName' => '',
            'Amount' => '',
            'DateSatisfied' => '',
            'Remarks' => '',
            'PropertyCharges' => '',
        ];
    }

    /** @return array<string, mixed>|null */
    private function findCharge(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = Database::connection()->prepare(
            'SELECT ch.*, c.CompanyName, c.RegistrationNo
             FROM CompanyCharges ch
             INNER JOIN Companies c ON c.CompanyID = ch.CompanyID
             WHERE ch.ChargeID = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @return list<array{CompanyID:int|string,CompanyName:string,RegistrationNo:string}> */
    private function companyOptions(): array
    {
        return Database::connection()
            ->query('SELECT CompanyID, CompanyName, RegistrationNo FROM Companies ORDER BY CompanyName ASC')
            ->fetchAll();
    }

    /** @return array{values: array<string, mixed>, bind: array<string, mixed>, errors: array<string, string>} */
    private function validatedInput(?int $chargeId = null, ?int $forcedCompanyId = null): array
    {
        $values = [
            'CompanyID' => $forcedCompanyId !== null
                ? (string) $forcedCompanyId
                : trim((string) ($_POST['CompanyID'] ?? '')),
            'SrNo' => trim((string) ($_POST['SrNo'] ?? '')),
            'DateOfInstrument' => trim((string) ($_POST['DateOfInstrument'] ?? '')),
            'DateOfCertificate' => trim((string) ($_POST['DateOfCertificate'] ?? '')),
            'BankName' => trim((string) ($_POST['BankName'] ?? '')),
            'Amount' => trim((string) ($_POST['Amount'] ?? '')),
            'DateSatisfied' => trim((string) ($_POST['DateSatisfied'] ?? '')),
            'Remarks' => trim((string) ($_POST['Remarks'] ?? '')),
            'PropertyCharges' => trim((string) ($_POST['PropertyCharges'] ?? '')),
        ];

        $errors = [];
        $companyId = (int) $values['CompanyID'];
        if ($companyId <= 0 || !$this->companyExists($companyId)) {
            $errors['CompanyID'] = $forcedCompanyId !== null
                ? 'Add a charge from a company Charges tab.'
                : 'Select a valid company.';
        }

        $srNo = $this->nullableInt($values['SrNo']);
        if ($values['SrNo'] === '') {
            $srNo = $companyId > 0 ? $this->nextSrNo($companyId) : null;
            $values['SrNo'] = $srNo !== null ? (string) $srNo : '';
        } elseif ($srNo === null || $srNo <= 0) {
            $errors['SrNo'] = 'Sr No must be a positive number.';
        } elseif ($companyId > 0 && $this->srNoTaken($companyId, $srNo, $chargeId)) {
            $errors['SrNo'] = 'This Sr No is already used for the company.';
        }

        $amount = $this->nullableDecimal($values['Amount']);
        if ($values['Amount'] !== '' && $amount === null) {
            $errors['Amount'] = 'Amount must be a number.';
        }

        foreach (['DateOfInstrument', 'DateOfCertificate', 'DateSatisfied'] as $dateField) {
            if ($values[$dateField] !== '' && $this->nullableDate($values[$dateField]) === null) {
                $errors[$dateField] = 'Enter a valid date.';
            }
        }

        $bind = [
            ':CompanyID' => $companyId,
            ':SrNo' => $srNo ?? 0,
            ':DateOfInstrument' => $this->nullableDate($values['DateOfInstrument']),
            ':DateOfCertificate' => $this->nullableDate($values['DateOfCertificate']),
            ':BankName' => $this->nullableString($values['BankName'], 250),
            ':Amount' => $amount ?? 0,
            ':DateSatisfied' => $this->nullableDate($values['DateSatisfied']),
            ':Remarks' => $this->nullableText($values['Remarks']),
            ':PropertyCharges' => $this->nullableText($values['PropertyCharges']),
        ];

        return ['values' => $values, 'bind' => $bind, 'errors' => $errors];
    }

    private function nextSrNo(int $companyId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COALESCE(MAX(SrNo), 0) + 1 FROM CompanyCharges WHERE CompanyID = :id'
        );
        $stmt->execute([':id' => $companyId]);

        return max(1, (int) $stmt->fetchColumn());
    }

    private function srNoTaken(int $companyId, int $srNo, ?int $chargeId): bool
    {
        $sql = 'SELECT ChargeID FROM CompanyCharges WHERE CompanyID = :company AND SrNo = :sr';
        $params = [':company' => $companyId, ':sr' => $srNo];
        if ($chargeId !== null && $chargeId > 0) {
            $sql .= ' AND ChargeID <> :id';
            $params[':id'] = $chargeId;
        }
        $sql .= ' LIMIT 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        return (bool) $stmt->fetchColumn();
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

    private function nullableText(string $value): ?string
    {
        $value = trim($value);
        return $value === '' ? null : $value;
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
            'title' => 'Charge not found',
            'user' => Auth::user(),
        ], 'layouts/app');
    }
}
