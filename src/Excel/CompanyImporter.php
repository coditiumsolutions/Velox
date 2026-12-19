<?php

declare(strict_types=1);

namespace Velox\Excel;

use DateTime;
use PDO;
use Throwable;

final class CompanyImporter
{
    /** @var array<string, string> */
    private const HEADER_MAP = [
        'registration no' => 'RegistrationNo',
        'registrationno' => 'RegistrationNo',
        'reg no' => 'RegistrationNo',
        'reg. no' => 'RegistrationNo',
        'company' => 'CompanyName',
        'company name' => 'CompanyName',
        'name of company' => 'CompanyName',
        'companyname' => 'CompanyName',
        'registered office' => 'RegisteredAddress',
        'registered address' => 'RegisteredAddress',
        'registeredaddress' => 'RegisteredAddress',
        'address' => 'RegisteredAddress',
        'province' => 'Province',
        'date incorporated' => 'DateOfIncorporation',
        'date of incorporation' => 'DateOfIncorporation',
        'dateofincorporation' => 'DateOfIncorporation',
        'incorporated' => 'DateOfIncorporation',
        'paid up shares' => 'SharesIssued',
        'shares issued' => 'SharesIssued',
        'sharesissued' => 'SharesIssued',
        'divided into paid-up' => 'SharesIssued',
        'divided into paid up' => 'SharesIssued',
        'divide into paid up' => 'SharesIssued',
        'divideintopaidup' => 'SharesIssued',
        'number of shares' => 'TotalShares',
        'total shares' => 'TotalShares',
        'totalshares' => 'TotalShares',
        'divided into' => 'TotalShares',
        'dividedinto' => 'TotalShares',
        'share' => 'ParValue',
        'par value' => 'ParValue',
        'parvalue' => 'ParValue',
        'authorized capital' => 'AuthorizedCapital',
        'authorised capital' => 'AuthorizedCapital',
        'authorize capital' => 'AuthorizedCapital',
        'authorizedcapital' => 'AuthorizedCapital',
        'paid up capital' => 'PaidUpCapital',
        'paid-up capital' => 'PaidUpCapital',
        'paidupcapital' => 'PaidUpCapital',
        'share paid-up' => 'SharePaidUp',
        'share paid up' => 'SharePaidUp',
        'sharepaidup' => 'SharePaidUp',
        'nature of business' => 'NatureOfBusiness',
        'line of business' => 'NatureOfBusiness',
        'natureofbusiness' => 'NatureOfBusiness',
        'ceo' => 'CEO',
        'chief executive' => 'CEO',
        'company secretary' => 'CompanySecretary',
        'auditor' => 'AuditorName',
        'auditor name' => 'AuditorName',
        'legal advisor' => 'LegalAdvisor',
    ];

    /**
     * @return array{imported:int,updated:int,skipped:int,errors:list<string>}
     */
    public function importFile(PDO $pdo, string $path): array
    {
        $rows = SpreadsheetReader::readAssociativeRows($path);
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $insert = $pdo->prepare(
            'INSERT INTO Companies (
                RegistrationNo, CompanyName, RegisteredAddress, Province, DateOfIncorporation,
                NatureOfBusiness, TotalShares, ParValue, AuthorizedCapital, SharesIssued, PaidUpCapital,
                SharePaidUp, AuditorName, LegalAdvisor, CEO, CompanySecretary
            ) VALUES (
                :RegistrationNo, :CompanyName, :RegisteredAddress, :Province, :DateOfIncorporation,
                :NatureOfBusiness, :TotalShares, :ParValue, :AuthorizedCapital, :SharesIssued, :PaidUpCapital,
                :SharePaidUp, :AuditorName, :LegalAdvisor, :CEO, :CompanySecretary
            )'
        );

        $update = $pdo->prepare(
            'UPDATE Companies SET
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
                CompanySecretary = :CompanySecretary
             WHERE RegistrationNo = :RegistrationNo'
        );

        $find = $pdo->prepare(
            'SELECT CompanyID, Province, ParValue, SharePaidUp
             FROM Companies
             WHERE RegistrationNo = :RegistrationNo
             LIMIT 1'
        );

        foreach ($rows as $index => $raw) {
            $rowNum = $index + 2;
            $mapped = $this->mapRow($raw);
            $reg = mb_substr(trim($mapped['RegistrationNo'] ?? ''), 0, 30);
            $name = trim($mapped['CompanyName'] ?? '');
            $address = trim($mapped['RegisteredAddress'] ?? '');

            if ($reg === '' || $name === '') {
                $skipped++;
                $errors[] = "Row {$rowNum}: registration number and company name are required.";
                continue;
            }

            if ($address === '') {
                $address = 'N/A';
            }

            $bind = [
                ':RegistrationNo' => $reg,
                ':CompanyName' => mb_substr($name, 0, 250),
                ':RegisteredAddress' => mb_substr($address, 0, 500),
                ':Province' => $this->nullableString($mapped['Province'] ?? null, 120),
                ':DateOfIncorporation' => $this->parseDate($mapped['DateOfIncorporation'] ?? null),
                ':NatureOfBusiness' => $this->nullableString($mapped['NatureOfBusiness'] ?? null, 250),
                ':TotalShares' => $this->parseInt($mapped['TotalShares'] ?? null),
                ':ParValue' => $this->parseDecimal($mapped['ParValue'] ?? null),
                ':AuthorizedCapital' => $this->parseDecimal($mapped['AuthorizedCapital'] ?? null),
                ':SharesIssued' => $this->parseInt($mapped['SharesIssued'] ?? null),
                ':PaidUpCapital' => $this->parseDecimal($mapped['PaidUpCapital'] ?? null),
                ':SharePaidUp' => $this->parseDecimal($mapped['SharePaidUp'] ?? null),
                ':AuditorName' => $this->nullableString($mapped['AuditorName'] ?? null, 250),
                ':LegalAdvisor' => $this->nullableString($mapped['LegalAdvisor'] ?? null, 250),
                ':CEO' => $this->nullableString($mapped['CEO'] ?? null, 250),
                ':CompanySecretary' => $this->nullableString($mapped['CompanySecretary'] ?? null, 250),
            ];

            try {
                $find->execute([':RegistrationNo' => $reg]);
                $existing = $find->fetch();

                if ($existing) {
                    if (!array_key_exists('Province', $mapped)) {
                        $bind[':Province'] = $existing['Province'];
                    }
                    if (!array_key_exists('ParValue', $mapped)) {
                        $bind[':ParValue'] = $existing['ParValue'];
                    }
                    if (!array_key_exists('SharePaidUp', $mapped)) {
                        $bind[':SharePaidUp'] = $existing['SharePaidUp'];
                    }
                    $update->execute($bind);
                    $updated++;
                } else {
                    $insert->execute($bind);
                    $imported++;
                }
            } catch (Throwable $e) {
                $skipped++;
                $errors[] = "Row {$rowNum}: could not save ({$e->getMessage()}).";
            }
        }

        return compact('imported', 'updated', 'skipped', 'errors');
    }

    /**
     * @param array<string, string> $raw
     * @return array<string, string>
     */
    private function mapRow(array $raw): array
    {
        $out = [];
        foreach ($raw as $header => $value) {
            $key = self::HEADER_MAP[$this->normalizeHeader($header)] ?? null;
            if ($key !== null) {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    private function normalizeHeader(string $header): string
    {
        $header = strtolower(trim($header));
        $header = preg_replace('/\s+/', ' ', $header) ?? $header;

        return $header;
    }

    private function nullableString(?string $value, int $max): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private function parseInt(mixed $value): ?int
    {
        $n = $this->parseNumber($value);
        return $n === null ? null : (int) round((float) $n);
    }

    private function parseDecimal(mixed $value): ?string
    {
        return $this->parseNumber($value);
    }

    private function parseNumber(mixed $value): ?string
    {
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

    private function parseDate(mixed $value): ?string
    {
        $raw = trim((string) $value);
        if ($raw === '' || $raw === '0' || $raw === '00/00/0000') {
            return null;
        }

        // Excel serial date
        if (is_numeric($raw) && (float) $raw > 20000 && (float) $raw < 80000) {
            $unix = ((int) $raw - 25569) * 86400;
            return gmdate('Y-m-d', $unix);
        }

        $dt = DateTime::createFromFormat('m/d/Y', $raw)
            ?: DateTime::createFromFormat('n/j/Y', $raw)
            ?: DateTime::createFromFormat('d/m/Y', $raw)
            ?: DateTime::createFromFormat('Y-m-d', $raw);

        if ($dt instanceof DateTime) {
            return $dt->format('Y-m-d');
        }

        $ts = strtotime($raw);
        return $ts === false ? null : date('Y-m-d', $ts);
    }
}
