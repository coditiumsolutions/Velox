<?php

declare(strict_types=1);

namespace Velox\Controllers;

use PDO;
use Throwable;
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

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        View::render('directors/index', [
            'title' => 'Directors — Velox',
            'user' => Auth::user(),
            'directors' => $stmt->fetchAll(),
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

        $director = $this->findDirector((int) $id);
        if (!$director) {
            $this->notFound();
            return;
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        View::render('directors/show', [
            'title' => $director['DirectorName'] . ' — Velox',
            'user' => Auth::user(),
            'director' => $director,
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

        View::render('directors/form', [
            'title' => 'Add Director — Velox',
            'user' => Auth::user(),
            'mode' => 'create',
            'director' => $this->emptyDirector($companyId),
            'companies' => [],
            'returnCompanyId' => $companyId,
            'errors' => $companyId > 0 ? [] : ['CompanyID' => 'Add a director from a company Directors tab.'],
        ], 'layouts/app');
    }

    public function store(): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $returnCompanyId = (int) ($_POST['return_company_id'] ?? $_POST['CompanyID'] ?? 0);
        $data = $this->validatedInput($returnCompanyId > 0 ? $returnCompanyId : null);
        if ($data['errors']) {
            View::render('directors/form', [
                'title' => 'Add Director — Velox',
                'user' => Auth::user(),
                'mode' => 'create',
                'director' => $data['values'],
                'companies' => [],
                'returnCompanyId' => $returnCompanyId,
                'errors' => $data['errors'],
            ], 'layouts/app');
            return;
        }

        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare(
                'INSERT INTO CompanyDirectors (
                    CompanyID, DirectorName, Address, NoOfShares, DirectorType,
                    DateOfAppointment, DateOfResignation, CNICNumber
                 ) VALUES (
                    :CompanyID, :DirectorName, :Address, :NoOfShares, :DirectorType,
                    :DateOfAppointment, :DateOfResignation, :CNICNumber
                 )'
            );
            $stmt->execute($data['bind']);
            $newId = (int) $pdo->lastInsertId();

            $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Director added successfully.'];
            $companyId = (int) $data['bind'][':CompanyID'];
            header('Location: /companies/' . $companyId . '?tab=directors');
            exit;
        } catch (Throwable $e) {
            View::render('directors/form', [
                'title' => 'Add Director — Velox',
                'user' => Auth::user(),
                'mode' => 'create',
                'director' => $data['values'],
                'companies' => [],
                'returnCompanyId' => $returnCompanyId,
                'errors' => ['form' => 'Could not add director.'],
            ], 'layouts/app');
        }
    }

    public function edit(string $id): void
    {
        Auth::requireLogin();

        $director = $this->findDirector((int) $id);
        if (!$director) {
            $this->notFound();
            return;
        }

        View::render('directors/form', [
            'title' => 'Edit Director — Velox',
            'user' => Auth::user(),
            'mode' => 'edit',
            'director' => $director,
            'companies' => $this->companyOptions(),
            'returnCompanyId' => 0,
            'errors' => [],
        ], 'layouts/app');
    }

    public function update(string $id): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $directorId = (int) $id;
        $existing = $this->findDirector($directorId);
        if (!$existing) {
            $this->notFound();
            return;
        }

        $data = $this->validatedInput();
        if ($data['errors']) {
            $data['values']['DirectorID'] = $directorId;
            View::render('directors/form', [
                'title' => 'Edit Director — Velox',
                'user' => Auth::user(),
                'mode' => 'edit',
                'director' => $data['values'],
                'companies' => $this->companyOptions(),
                'returnCompanyId' => 0,
                'errors' => $data['errors'],
            ], 'layouts/app');
            return;
        }

        try {
            $stmt = Database::connection()->prepare(
                'UPDATE CompanyDirectors SET
                    CompanyID = :CompanyID,
                    DirectorName = :DirectorName,
                    Address = :Address,
                    NoOfShares = :NoOfShares,
                    DirectorType = :DirectorType,
                    DateOfAppointment = :DateOfAppointment,
                    DateOfResignation = :DateOfResignation,
                    CNICNumber = :CNICNumber
                 WHERE DirectorID = :DirectorID'
            );
            $bind = $data['bind'];
            $bind[':DirectorID'] = $directorId;
            $stmt->execute($bind);

            $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Director updated successfully.'];
            header('Location: /directors/' . $directorId);
            exit;
        } catch (Throwable $e) {
            $data['values']['DirectorID'] = $directorId;
            View::render('directors/form', [
                'title' => 'Edit Director — Velox',
                'user' => Auth::user(),
                'mode' => 'edit',
                'director' => $data['values'],
                'companies' => $this->companyOptions(),
                'returnCompanyId' => 0,
                'errors' => ['form' => 'Could not update director.'],
            ], 'layouts/app');
        }
    }

    public function destroy(string $id): void
    {
        Auth::requireLogin();
        $this->assertCsrf();

        $directorId = (int) $id;
        $existing = $this->findDirector($directorId);
        if (!$existing) {
            $this->notFound();
            return;
        }

        $stmt = Database::connection()->prepare('DELETE FROM CompanyDirectors WHERE DirectorID = :id');
        $stmt->execute([':id' => $directorId]);

        $_SESSION['flash'] = ['type' => 'ok', 'message' => 'Director deleted successfully.'];
        header('Location: /directors');
        exit;
    }

    /** @return array<string, mixed> */
    private function emptyDirector(int $companyId): array
    {
        return [
            'DirectorID' => 0,
            'CompanyID' => $companyId > 0 ? $companyId : '',
            'DirectorName' => '',
            'Address' => '',
            'NoOfShares' => '',
            'DirectorType' => '',
            'DateOfAppointment' => '',
            'DateOfResignation' => '',
            'CNICNumber' => '',
        ];
    }

    /** @return array<string, mixed>|null */
    private function findDirector(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = Database::connection()->prepare(
            'SELECT d.*, c.CompanyName, c.RegistrationNo
             FROM CompanyDirectors d
             INNER JOIN Companies c ON c.CompanyID = d.CompanyID
             WHERE d.DirectorID = :id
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
    private function validatedInput(?int $forcedCompanyId = null): array
    {
        $values = [
            'CompanyID' => $forcedCompanyId !== null
                ? (string) $forcedCompanyId
                : trim((string) ($_POST['CompanyID'] ?? '')),
            'DirectorName' => trim((string) ($_POST['DirectorName'] ?? '')),
            'Address' => trim((string) ($_POST['Address'] ?? '')),
            'NoOfShares' => trim((string) ($_POST['NoOfShares'] ?? '')),
            'DirectorType' => trim((string) ($_POST['DirectorType'] ?? '')),
            'DateOfAppointment' => trim((string) ($_POST['DateOfAppointment'] ?? '')),
            'DateOfResignation' => trim((string) ($_POST['DateOfResignation'] ?? '')),
            'CNICNumber' => trim((string) ($_POST['CNICNumber'] ?? '')),
        ];

        $errors = [];
        $companyId = (int) $values['CompanyID'];
        if ($companyId <= 0 || !$this->companyExists($companyId)) {
            $errors['CompanyID'] = $forcedCompanyId !== null
                ? 'Add a director from a company Directors tab.'
                : 'Select a valid company.';
        }
        if ($values['DirectorName'] === '') {
            $errors['DirectorName'] = 'Director name is required.';
        }

        $shares = $this->nullableInt($values['NoOfShares']);
        if ($values['NoOfShares'] !== '' && $shares === null) {
            $errors['NoOfShares'] = 'Shares must be a number.';
        }

        $bind = [
            ':CompanyID' => $companyId,
            ':DirectorName' => mb_substr($values['DirectorName'], 0, 250),
            ':Address' => $this->nullableString($values['Address'], 500),
            ':NoOfShares' => $shares ?? 0,
            ':DirectorType' => $this->nullableString($values['DirectorType'], 100),
            ':DateOfAppointment' => $this->nullableDate($values['DateOfAppointment']),
            ':DateOfResignation' => $this->nullableDate($values['DateOfResignation']),
            ':CNICNumber' => $this->nullableString($values['CNICNumber'], 15),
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
            'title' => 'Director not found',
            'user' => Auth::user(),
        ], 'layouts/app');
    }
}
