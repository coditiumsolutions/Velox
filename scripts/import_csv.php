<?php

declare(strict_types=1);

/**
 * Import Table1/2/3 CSVs into Hostinger (or local) Velox schema.
 *
 * Usage:
 *   php scripts/import_csv.php
 *   php scripts/import_csv.php --local
 */

require dirname(__DIR__) . '/bootstrap.php';

use Velox\Database;

$dataDir = dirname(__DIR__) . '/sql/data';
$useLocal = in_array('--local', $argv ?? [], true);

if ($useLocal) {
    // Force local overrides for one-off local imports.
    $_ENV['DB_HOST'] = '127.0.0.1';
    $_ENV['DB_PORT'] = '3306';
    $_ENV['DB_DATABASE'] = 'velox';
    $_ENV['DB_USERNAME'] = 'root';
    $_ENV['DB_PASSWORD'] = '';
    Database::reset();
}

function normalizeRegNo(string $value): string
{
    $value = trim($value);
    $value = preg_replace('/\s+/', '', $value) ?? $value;
    // Keep alphanumeric, slash, hyphen
    $value = preg_replace('/[^A-Za-z0-9\/\-]/', '', $value) ?? $value;

    return strtoupper($value);
}

function parseNumber(mixed $value): ?string
{
    if ($value === null) {
        return null;
    }

    $raw = trim((string) $value);
    if ($raw === '' || $raw === '-' || strcasecmp($raw, 'NULL') === 0) {
        return null;
    }

    $cleaned = str_replace([',', ' '], '', $raw);
    if ($cleaned === '' || !is_numeric($cleaned)) {
        return null;
    }

    return $cleaned;
}

function parseDate(mixed $value): ?string
{
    if ($value === null) {
        return null;
    }

    $raw = trim((string) $value);
    if ($raw === '' || $raw === '0' || $raw === '00/00/0000') {
        return null;
    }

    $dt = DateTime::createFromFormat('m/d/Y', $raw)
        ?: DateTime::createFromFormat('n/j/Y', $raw)
        ?: DateTime::createFromFormat('d/m/Y', $raw)
        ?: DateTime::createFromFormat('Y-m-d', $raw);

    if (!$dt instanceof DateTime) {
        $ts = strtotime($raw);
        if ($ts === false) {
            return null;
        }

        return date('Y-m-d', $ts);
    }

    $errors = DateTime::getLastErrors();
    if (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0) {
        return null;
    }

    return $dt->format('Y-m-d');
}

function openCsv(string $path): Generator
{
    $fh = fopen($path, 'rb');
    if ($fh === false) {
        throw new RuntimeException("Cannot open CSV: {$path}");
    }

    // Strip UTF-8 BOM if present
    $bom = fread($fh, 3);
    if ($bom !== "\xEF\xBB\xBF") {
        rewind($fh);
    }

    $header = fgetcsv($fh);
    if ($header === false) {
        fclose($fh);
        throw new RuntimeException("Empty CSV: {$path}");
    }

    $header = array_map(static fn($h) => trim((string) $h), $header);

    while (($row = fgetcsv($fh)) !== false) {
        if (count($row) === 1 && trim((string) $row[0]) === '') {
            continue;
        }

        // Pad short rows
        if (count($row) < count($header)) {
            $row = array_pad($row, count($header), null);
        }

        $assoc = [];
        foreach ($header as $i => $col) {
            $assoc[$col] = $row[$i] ?? null;
        }

        yield $assoc;
    }

    fclose($fh);
}

function connectWithRetry(int $attempts = 12): PDO
{
    $last = null;

    for ($i = 1; $i <= $attempts; $i++) {
        try {
            Database::reset();
            $pdo = Database::connection(1);
            echo "Connected (attempt {$i})\n";

            return $pdo;
        } catch (Throwable $e) {
            $last = $e;
            echo "Connect attempt {$i} failed: {$e->getMessage()}\n";
            usleep(1500000);
        }
    }

    throw new RuntimeException('Could not connect after retries: ' . ($last?->getMessage() ?? 'unknown'));
}

$files = [
    'companies' => $dataDir . '/Table1.csv',
    'charges' => $dataDir . '/Table2_SummaryOfCharges.csv',
    'directors' => $dataDir . '/Table3_ListOfDirectors.csv',
];

foreach ($files as $label => $path) {
    if (!is_file($path)) {
        fwrite(STDERR, "Missing {$label} file: {$path}\n");
        exit(1);
    }
}

$pdo = connectWithRetry();
$pdo->exec('SET NAMES utf8mb4');

try {
    // TRUNCATE implicitly commits on MySQL, so do clears outside a transaction.
    echo "Clearing existing related data...\n";
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    $pdo->exec('TRUNCATE TABLE ChargeBanks');
    $pdo->exec('TRUNCATE TABLE CompanyCharges');
    $pdo->exec('TRUNCATE TABLE CompanyDirectors');
    $pdo->exec('TRUNCATE TABLE CompanyBanks');
    $pdo->exec('TRUNCATE TABLE CompanyAuditors');
    $pdo->exec('TRUNCATE TABLE Companies');
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

    $pdo->beginTransaction();

    // --- Companies (Table1) ---
    $insertCompany = $pdo->prepare(
        'INSERT INTO Companies (
            RegistrationNo, CompanyName, RegisteredAddress, DateOfIncorporation,
            TotalShares, AuthorizedCapital, SharesIssued, PaidUpCapital
        ) VALUES (
            :RegistrationNo, :CompanyName, :RegisteredAddress, :DateOfIncorporation,
            :TotalShares, :AuthorizedCapital, :SharesIssued, :PaidUpCapital
        )'
    );

    $companyCount = 0;
    $companySkipped = 0;
    $companyDupes = 0;
    $altRegIndex = []; // normalized variants → CompanyID
    $seenRegNos = [];

    foreach (openCsv($files['companies']) as $row) {
        $regRaw = trim((string) ($row['Registration No'] ?? ''));
        $name = trim((string) ($row['Company'] ?? ''));
        $address = trim((string) ($row['Registered Office'] ?? ''));

        if ($regRaw === '' || $name === '') {
            $companySkipped++;
            continue;
        }

        if ($address === '') {
            $address = 'N/A';
        }

        // Keep original trimmed value in DB for uniqueness; normalize only for joins.
        $regStored = mb_substr($regRaw, 0, 30);
        $regNorm = normalizeRegNo($regRaw);

        if (isset($seenRegNos[$regStored]) || isset($seenRegNos[$regNorm])) {
            $companyDupes++;
            continue;
        }

        $insertCompany->execute([
            ':RegistrationNo' => $regStored,
            ':CompanyName' => mb_substr($name, 0, 250),
            ':RegisteredAddress' => mb_substr($address, 0, 500),
            ':DateOfIncorporation' => parseDate($row['Date Incorporated'] ?? null),
            ':TotalShares' => parseNumber($row['Number of Shares'] ?? null),
            ':AuthorizedCapital' => parseNumber($row['Authorized Capital'] ?? null),
            ':SharesIssued' => parseNumber($row['Paid Up Shares'] ?? null),
            ':PaidUpCapital' => parseNumber($row['Paid Up Capital'] ?? null),
        ]);

        $id = (int) $pdo->lastInsertId();
        $seenRegNos[$regStored] = $id;
        $seenRegNos[$regNorm] = $id;

        // Index common variants for joining child CSVs
        $altRegIndex[$regNorm] = $id;
        $altRegIndex[normalizeRegNo($regStored)] = $id;
        $stripped = ltrim($regNorm, '0');
        if ($stripped !== '' && $stripped !== $regNorm) {
            $altRegIndex[$stripped] = $id;
        }
        $companyCount++;
    }

    echo "Companies inserted: {$companyCount} (skipped {$companySkipped}, duplicates {$companyDupes})\n";

    $resolveCompanyId = static function (string $regRaw) use ($altRegIndex): ?int {
        $norm = normalizeRegNo($regRaw);
        if ($norm === '') {
            return null;
        }

        if (isset($altRegIndex[$norm])) {
            return $altRegIndex[$norm];
        }

        $stripped = ltrim($norm, '0');
        if ($stripped !== '' && isset($altRegIndex[$stripped])) {
            return $altRegIndex[$stripped];
        }

        // Try dropping a leading I- / 1- prefix differences
        $noPrefix = preg_replace('/^[I1]-/i', '', $norm) ?? $norm;
        if ($noPrefix !== $norm) {
            if (isset($altRegIndex[$noPrefix])) {
                return $altRegIndex[$noPrefix];
            }
            $s2 = ltrim($noPrefix, '0');
            if ($s2 !== '' && isset($altRegIndex[$s2])) {
                return $altRegIndex[$s2];
            }
        }

        // Try with I- prefix
        foreach (['I-' . $norm, 'I-' . ltrim($norm, '0'), '1-' . $norm, '1-' . ltrim($norm, '0')] as $variant) {
            if (isset($altRegIndex[$variant])) {
                return $altRegIndex[$variant];
            }
        }

        return null;
    };

    // --- Charges (Table2) ---
    $insertCharge = $pdo->prepare(
        'INSERT INTO CompanyCharges (
            CompanyID, SrNo, DescriptionOfInstrument, DateOfInstrument,
            DateOfCertificate, ParticularsOfProperty, Amount, Form
        ) VALUES (
            :CompanyID, :SrNo, :DescriptionOfInstrument, :DateOfInstrument,
            :DateOfCertificate, :ParticularsOfProperty, :Amount, :Form
        )'
    );

    $chargeCount = 0;
    $chargeSkipped = 0;
    $chargeOrphans = 0;
    $seenChargeKeys = [];

    foreach (openCsv($files['charges']) as $row) {
        $regRaw = (string) ($row['Registration No'] ?? '');
        $companyId = $resolveCompanyId($regRaw);

        if ($companyId === null) {
            $chargeOrphans++;
            continue;
        }

        $srRaw = trim((string) ($row['SrNo'] ?? ''));
        $srNo = (int) preg_replace('/\D+/', '', $srRaw);
        if ($srNo <= 0) {
            $chargeSkipped++;
            continue;
        }

        $key = $companyId . ':' . $srNo;
        if (isset($seenChargeKeys[$key])) {
            // Duplicate SrNo for same company — bump uniquely within import
            $srNo = $srNo * 1000 + (++$seenChargeKeys[$key]);
            $key = $companyId . ':' . $srNo;
        }
        $seenChargeKeys[$key] = $seenChargeKeys[$key] ?? 1;

        $instrument = trim((string) ($row['Instrument'] ?? ''));
        $desc = trim((string) ($row['Description Of Instrument'] ?? ''));
        $particulars = trim((string) ($row['Particulars Of Property'] ?? ''));

        $insertCharge->execute([
            ':CompanyID' => $companyId,
            ':SrNo' => $srNo,
            ':DescriptionOfInstrument' => $desc !== '' ? mb_substr($desc, 0, 500) : null,
            ':DateOfInstrument' => parseDate($row['Date O fInstrument'] ?? $row['Date Of Instrument'] ?? null),
            ':DateOfCertificate' => parseDate($row['Date Of Certificate'] ?? null),
            ':ParticularsOfProperty' => $particulars !== '' ? $particulars : null,
            ':Amount' => 0,
            ':Form' => $instrument !== '' ? mb_substr($instrument, 0, 100) : null,
        ]);

        $chargeCount++;
    }

    echo "Charges inserted: {$chargeCount} (skipped {$chargeSkipped}, no matching company {$chargeOrphans})\n";

    // --- Directors (Table3) ---
    $insertDirector = $pdo->prepare(
        'INSERT INTO CompanyDirectors (
            CompanyID, DirectorName, Address, NoOfShares, DateOfAppointment
        ) VALUES (
            :CompanyID, :DirectorName, :Address, :NoOfShares, :DateOfAppointment
        )'
    );

    $directorCount = 0;
    $directorSkipped = 0;
    $directorOrphans = 0;

    foreach (openCsv($files['directors']) as $row) {
        $regRaw = (string) ($row['Registration No'] ?? '');
        $companyId = $resolveCompanyId($regRaw);
        $name = trim((string) ($row['Director Name'] ?? ''));

        if ($companyId === null) {
            $directorOrphans++;
            continue;
        }

        if ($name === '') {
            $directorSkipped++;
            continue;
        }

        $shares = parseNumber($row['No Of Shares'] ?? null);
        $address = trim((string) ($row['Address'] ?? ''));

        $insertDirector->execute([
            ':CompanyID' => $companyId,
            ':DirectorName' => mb_substr($name, 0, 250),
            ':Address' => $address !== '' ? mb_substr($address, 0, 500) : null,
            ':NoOfShares' => $shares !== null ? (int) $shares : 0,
            ':DateOfAppointment' => parseDate($row['Date Appointment'] ?? null),
        ]);

        $directorCount++;
    }

    echo "Directors inserted: {$directorCount} (skipped {$directorSkipped}, no matching company {$directorOrphans})\n";

    if ($pdo->inTransaction()) {
        $pdo->commit();
    }
    echo "Import committed successfully.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Import failed: ' . $e->getMessage() . "\n");
    exit(1);
}

$counts = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM Companies) AS companies,
        (SELECT COUNT(*) FROM CompanyCharges) AS charges,
        (SELECT COUNT(*) FROM CompanyDirectors) AS directors'
)->fetch();

echo "Final counts — Companies: {$counts['companies']}, Charges: {$counts['charges']}, Directors: {$counts['directors']}\n";
