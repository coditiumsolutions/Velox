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

$groups = [];
foreach ($charges as $charge) {
    $bank = $blank($charge['BankName'] ?? '', 'Unspecified Bank');
    $groups[$bank][] = $charge;
}
uksort($groups, static fn(string $a, string $b): int => strnatcasecmp($a, $b));
$companyName = strtoupper($blank($company['CompanyName'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= View::e($title) ?></title>
<style>
    @page { size: letter portrait; margin: 0.85in 0.7in 0.75in; }
    body { font-family: "Times New Roman", Times, serif; font-size: 10pt; color: #000; margin: 0; }
    .company-name {
        position: fixed;
        top: -0.45in;
        left: 0;
        right: 0;
        text-align: right;
        font-size: 10pt;
        font-weight: bold;
    }
    h1 {
        margin: 0 0 14pt;
        padding: 4pt 6pt;
        border: 1px solid #000;
        background: #e8e8e8;
        font-size: 14pt;
        font-weight: normal;
        text-align: center;
    }
    h2 {
        margin: 12pt 0 6pt;
        font-size: 14pt;
        font-weight: bold;
        text-align: center;
        text-decoration: underline;
    }
    table.grid { width: 100%; border-collapse: collapse; margin: 0 0 8pt; }
    table.grid th, table.grid td {
        border: 1px solid #000;
        padding: 3pt 4pt;
        vertical-align: top;
        font-weight: normal;
        text-align: left;
    }
    table.grid th { font-weight: bold; }
    table.grid thead { display: table-header-group; }
    table.grid tr { page-break-inside: avoid; }
    table.grid .sr { width: 0.42in; text-align: center; }
    table.grid .instrument { width: 1.7in; }
    table.grid .amount { width: 0.95in; text-align: center; white-space: nowrap; }
    table.grid .particulars { text-align: justify; }
    table.grid .remarks { width: 1.35in; }
    table.grid .cert { width: 0.95in; white-space: nowrap; }
    .disclaimer { margin: 12pt 0 0; font-size: 8pt; }
    .disclaimer .label { font-weight: bold; text-decoration: underline; }
    .disclaimer .company-word { font-weight: bold; }
    .empty { margin: 10pt 0; }
</style>
</head>
<body>
<div class="company-name"><?= View::e($companyName) ?></div>
<h1>SUMMARY OF CHARGES (BANK WISE)</h1>
<?php if (!$groups): ?>
    <p class="empty">No charges on record.</p>
<?php endif; ?>
<?php foreach ($groups as $bankName => $groupCharges): ?>
    <h2><?= View::e(strtoupper((string) $bankName)) ?></h2>
    <table class="grid">
        <thead>
        <tr>
            <th class="sr">Sr. #</th>
            <th class="instrument">Date and Description of each Instrument</th>
            <th class="amount">Amount</th>
            <th>Short Particulars of property charged, mortgaged etc.</th>
            <th class="remarks">Remarks</th>
            <th class="cert">Date of Certificate</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($groupCharges as $charge): ?>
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
                <td class="sr"><?= (int) $charge['SrNo'] ?></td>
                <td class="instrument">
                    <?php if ($instrumentLines): ?>
                        <?php foreach ($instrumentLines as $lineIndex => $line): ?>
                            <?= $lineIndex > 0 ? '<br>' : '' ?><?= View::e($line) ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </td>
                <td class="amount"><?= View::e($money($charge['Amount'] ?? null)) ?></td>
                <td class="particulars"><?= View::e($blank($charge['ParticularsOfProperty'] ?? '')) ?></td>
                <td class="remarks"><?= View::e($blank($charge['Remarks'] ?? '')) ?></td>
                <td class="cert"><?= View::e($dateShort($charge['DateOfCertificate'] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endforeach; ?>
<?php if (trim((string) ($company['ChargeRemarks'] ?? '')) !== ''): ?>
    <p class="empty"><strong>Remarks:</strong> <?= View::e((string) $company['ChargeRemarks']) ?></p>
<?php endif; ?>
<p class="disclaimer"><span class="label">Disclaimer</span> The search report is based on the documents and information available in the records of the subject company at the SECP, at the time of compilation of Report, cases in which report any part-file is missing will not be part of the report. Discrepancies / short comings in the report if any must be reported in writing to <span class="company-word">company</span> within 7 days from date of acknowledgement/receipt else it will be considered as correct</p>
</body>
</html>
