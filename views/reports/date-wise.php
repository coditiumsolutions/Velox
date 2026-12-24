<?php
use Velox\View;
/** @var string $title */
/** @var array<string, mixed> $company */
/** @var list<array<string, mixed>> $charges */

$blank = static function ($value, string $fallback = ''): string {
    $text = trim((string) ($value ?? ''));
    return $text === '' ? $fallback : $text;
};
$dateShort = static function ($value): string {
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $text);
    return $dt ? $dt->format('d-m-y') : $text;
};
$money = static function ($value): string {
    if ($value === null || $value === '') {
        return '';
    }
    return number_format((float) $value, 0);
};
$companyName = strtoupper($blank($company['CompanyName'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= View::e($title) ?></title>
<style>
    @page { size: A4 landscape; margin: 0.7in 0.4in 0.55in; }
    body { font-family: "Times New Roman", Times, serif; font-size: 9.5pt; color: #000; margin: 0; }
    .company-name {
        position: fixed;
        top: -0.38in;
        left: 0;
        right: 0;
        text-align: right;
        font-size: 10pt;
        font-weight: bold;
    }
    h1 {
        margin: 0 0 10pt;
        padding: 4pt 6pt;
        border: 1px solid #000;
        background: #e8e8e8;
        font-size: 14pt;
        font-weight: normal;
        text-align: center;
    }
    table.grid { width: 100%; border-collapse: collapse; }
    table.grid th, table.grid td {
        border: 1px solid #000;
        padding: 3pt 4pt;
        vertical-align: top;
        font-weight: normal;
        text-align: left;
    }
    table.grid th { font-weight: bold; text-align: center; }
    table.grid thead { display: table-header-group; }
    table.grid tr { page-break-inside: avoid; }
    table.grid .bank { width: 1.55in; }
    table.grid .instrument { width: 1.85in; }
    table.grid .amount { width: 0.95in; text-align: center; white-space: nowrap; }
    table.grid .particulars { text-align: justify; }
    table.grid .remarks { width: 1.25in; }
    table.grid .cert { width: 1.15in; text-align: center; white-space: nowrap; }
    table.grid .satisfied { width: 0.85in; text-align: center; white-space: nowrap; }
    .disclaimer { margin: 10pt 0 0; font-size: 8pt; }
    .disclaimer .label { font-weight: bold; text-decoration: underline; }
    .empty { margin: 8pt 0; }
</style>
</head>
<body>
<div class="company-name"><?= View::e($companyName) ?></div>
<h1>SUMMARY OF CHARGES (DATE WISE)</h1>
<table class="grid">
    <thead>
    <tr>
        <th class="bank">Name of Bank</th>
        <th class="instrument">Date &amp; Description of each Instrument</th>
        <th class="amount">Amount PKR</th>
        <th>Short particulars of property charged, mortgaged etc.</th>
        <th class="remarks">Remarks</th>
        <th class="cert">Date of Certificate/Form Submitted</th>
        <th class="satisfied">Satisfied</th>
    </tr>
    </thead>
    <tbody>
    <?php if (!$charges): ?>
        <tr><td colspan="7">No charges on record.</td></tr>
    <?php endif; ?>
    <?php foreach ($charges as $charge): ?>
        <?php
        $instrumentLines = [];
        $form = $blank($charge['Form'] ?? '');
        $description = $blank($charge['DescriptionOfInstrument'] ?? '');
        $instrumentDate = $dateShort($charge['DateOfInstrument'] ?? '');
        if ($form !== '') {
            $instrumentLines[] = $form;
        }
        if ($description !== '') {
            $instrumentLines[] = $description;
        }
        if ($instrumentDate !== '') {
            $instrumentLines[] = 'Dated ' . $instrumentDate;
        }
        ?>
        <tr>
            <td class="bank"><?= View::e($blank($charge['BankName'] ?? '', 'Unspecified Bank')) ?></td>
            <td class="instrument">
                <?php foreach ($instrumentLines as $lineIndex => $line): ?>
                    <?= $lineIndex > 0 ? '<br>' : '' ?><?= View::e($line) ?>
                <?php endforeach; ?>
            </td>
            <td class="amount"><?= View::e($money($charge['Amount'] ?? null)) ?></td>
            <td class="particulars"><?= View::e($blank($charge['ParticularsOfProperty'] ?? '')) ?></td>
            <td class="remarks"><?= View::e($blank($charge['Remarks'] ?? '')) ?></td>
            <td class="cert"><?= View::e($dateShort($charge['DateOfCertificate'] ?? '')) ?></td>
            <td class="satisfied"><?= View::e($dateShort($charge['DateSatisfied'] ?? '')) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php if (trim((string) ($company['ChargeRemarks'] ?? '')) !== ''): ?>
    <p class="empty"><strong>Remarks:</strong> <?= View::e((string) $company['ChargeRemarks']) ?></p>
<?php endif; ?>
<p class="disclaimer"><span class="label">Disclaimer</span> The search report is based on the documents and information available in the records of the subject company at the SECP, at the time of compilation of Report, cases in which report any part-file is missing will not be part of the report. Discrepancies / short comings in the report if any must be reported in writing to Company within 7 days from date of acknowledgement/receipt else it will be considered as correct</p>
</body>
</html>
