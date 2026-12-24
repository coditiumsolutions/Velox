<?php
use Velox\View;
/** @var string $title */
/** @var array<string, mixed> $company */
/** @var list<array<string, mixed>> $directors */
/** @var list<array<string, mixed>> $shareholders */
/** @var list<string> $contents */
/** @var list<array{title:string,type:string,groups:array<string, list<array<string, mixed>>>}> $chargeSections */
/** @var string $printedOn */

$blank = static function ($value, string $fallback = ''): string {
    $text = trim((string) ($value ?? ''));
    return $text === '' ? $fallback : $text;
};
$money = static function ($value): string {
    if ($value === null || $value === '') {
        return '';
    }
    return number_format((float) $value, 0);
};
$shares = $money;
$dateShort = static function ($value): string {
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $text);
    return $dt ? $dt->format('d-m-y') : $text;
};
$dateLong = static function ($value): string {
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $text);
    return $dt ? $dt->format('d-m-Y') : $text;
};
$dateAppointed = static function ($value): string {
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $text);
    return $dt ? strtoupper($dt->format('d-M-y')) : $text;
};
$shareRate = $company['SharePaidUp'] ?? $company['ParValue'] ?? null;
$authorizedRate = $money($company['ParValue'] ?? null);
$paidUpRate = $money($shareRate);
$searchFrom = $dateLong($company['DateOfIncorporation'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= View::e($title) ?></title>
<style>
    @page { size: A4 portrait; margin: 0.35in 0.4in 0.45in; }
    body { font-family: "Times New Roman", Times, serif; font-size: 10pt; color: #000; margin: 0; }
    p { margin: 2.5pt 0; }
    u { text-decoration: underline; }

    .head h1 { margin: 4pt 0 1pt; font-size: 20pt; line-height: 1.1; }
    .head p { margin: 0 0 5pt; font-size: 8pt; }

    .box { border: 1px solid #000; border-bottom: 0; padding: 4pt 6pt 5pt; }
    .box-bottom { border-top: 0; border-bottom: 1px solid #000; min-height: 3.4in; }
    .printed { text-align: right; margin: 2pt 0 5pt; }
    .section-title { font-weight: bold; }
    .office { color: #ff0000; }

    .split { width: 100%; border-collapse: collapse; margin: 2.5pt 0; }
    .split td { padding: 0; vertical-align: top; }
    .split td.right { text-align: right; padding-left: 12pt; }

    table.grid { width: 100%; border-collapse: collapse; }
    table.grid th, table.grid td {
        border: 1px solid #000; padding: 2.5pt 4pt; vertical-align: top; font-weight: normal; text-align: left;
    }
    table.grid th { font-weight: bold; }
    table.grid .num { text-align: right; white-space: nowrap; }
    table.grid thead { display: table-header-group; }
    table.grid tr { page-break-inside: avoid; }

    .shareholders { width: 4.1in; margin: 5pt 0 8pt 6pt; }
    .content-item { margin: 2pt 0 2pt 3pt; font-weight: bold; }
    .search-range { margin-top: 10pt; }
    .disclaimer { margin: 4pt 0 0; font-size: 8pt; font-style: italic; }

    .charge-page { page-break-before: always; }
    .charge-page h2 { margin: 0 0 3pt; font-size: 14pt; text-align: center; }
    .charge-company, .charge-page h3 { margin: 7pt 0 4pt; font-size: 10pt; }
    .charge-remarks { margin: 8pt 0 4pt; }
    .charges { margin-bottom: 8pt; font-size: 9pt; }
</style>
</head>
<body>

<div class="head">
    <h1>SEARCH REPORT</h1>
    <p>FROM THE COMPANY'S RECORDS AT SECURITIES &amp; EXCHANGE COMMISSION OF PAKISTAN</p>
</div>

<div class="box">
    <p class="printed"><strong>DATE PRINTED</strong> <?= View::e($printedOn) ?></p>
    <p><strong><u>NAME OF COMPANY:</u></strong> <strong><?= View::e((string) $company['CompanyName']) ?></strong></p>

    <p class="section-title"><u>REGISTERED OFFICE</u></p>
    <p class="office">Office: <?= View::e($blank($company['RegisteredAddress'] ?? '')) ?></p>
    <p><strong>Province:</strong> <?= View::e($blank($company['Province'] ?? '')) ?></p>
    <p><strong>Date of Incorporation:</strong> <?= View::e($dateShort($company['DateOfIncorporation'] ?? '')) ?></p>
    <table class="split"><tr>
        <td><strong>Registration Number:</strong> <?= View::e($blank($company['RegistrationNo'] ?? '')) ?></td>
        <td class="right"><strong>Line of Business</strong> <?= View::e($blank($company['NatureOfBusiness'] ?? '')) ?></td>
    </tr></table>
    <p><strong>Date of Last Form A:</strong> <?= View::e($dateShort($company['LatestFormADate'] ?? '')) ?></p>
    <p><strong>Date of Last Form 9:</strong> <?= View::e($dateShort($company['LatestForm29Date'] ?? '')) ?></p>

    <p>
        <strong>AUTHORIZE CAPITAL</strong>
        Rs. <?= View::e($money($company['AuthorizedCapital'] ?? null)) ?>/-
        <strong>DIVIDED INTO</strong> <?= View::e($shares($company['TotalShares'] ?? null)) ?>
        <strong>SHARES @</strong> RS.<?= View::e($authorizedRate !== '' ? $authorizedRate . '/-' : '') ?>
    </p>
    <p>
        <strong>PAID UP CAPITAL</strong>
        Rs. <?= View::e($money($company['PaidUpCapital'] ?? null)) ?>
        <strong>DIVIDED INTO</strong> <?= View::e($shares($company['SharesIssued'] ?? null)) ?>
        <strong>SHARES @</strong> RS.<?= View::e($paidUpRate !== '' ? $paidUpRate . '/-' : '') ?>
    </p>
    <table class="split"><tr>
        <td><strong>CHIEF EXECUTIVE</strong> <?= View::e($blank($company['CEO'] ?? '', 'N/A')) ?></td>
        <td class="right"><strong>AUDITOR(s)</strong> <?= View::e($blank($company['AuditorName'] ?? '', 'N/A')) ?></td>
    </tr></table>
    <table class="split"><tr>
        <td><strong>LEGAL ADVISOR</strong> <?= View::e($blank($company['LegalAdvisor'] ?? '', 'N/A')) ?></td>
        <td class="right"><strong>SECRETARY</strong> <?= View::e($blank($company['CompanySecretary'] ?? '', 'N/A')) ?></td>
    </tr></table>
    <p class="section-title">DIRECTORS</p>
</div>

<table class="grid">
    <thead>
    <tr>
        <th>Name</th>
        <th>Appointment Date</th>
        <th>Shares</th>
        <th>NIC/PPN No</th>
        <th>Address</th>
    </tr>
    </thead>
    <tbody>
    <?php if (!$directors): ?>
        <tr><td colspan="5">No directors on record.</td></tr>
    <?php endif; ?>
    <?php foreach ($directors as $director): ?>
        <tr>
            <td><?= View::e((string) $director['DirectorName']) ?></td>
            <td><?= View::e($dateAppointed($director['DateOfAppointment'] ?? '')) ?></td>
            <td class="num"><?= View::e($shares($director['NoOfShares'] ?? 0)) ?></td>
            <td><?= View::e($blank($director['CNICNumber'] ?? '')) ?></td>
            <td><?= View::e($blank($director['Address'] ?? '')) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<div class="box box-bottom">
    <p class="section-title"><u>Other Shares holders</u></p>
    <table class="grid shareholders">
        <thead>
        <tr>
            <th><u>Name</u></th>
            <th><u>Share</u></th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$shareholders): ?>
            <tr><td colspan="2">No other shareholders on record.</td></tr>
        <?php endif; ?>
        <?php foreach ($shareholders as $shareholder): ?>
            <tr>
                <td><u><?= View::e((string) $shareholder['ShareholderName']) ?></u></td>
                <td><u><?= View::e((string) (int) ($shareholder['NoOfShares'] ?? 0)) ?></u></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p class="section-title"><u>CONTENT OF THE REPORT</u></p>
    <?php if (!$contents): ?>
        <p class="content-item">&gt; No contents selected.</p>
    <?php endif; ?>
    <?php foreach ($contents as $content): ?>
        <p class="content-item">&gt; <?= View::e($content) ?>.</p>
    <?php endforeach; ?>

    <p class="search-range">
        Search conducted on charges from:
        <?= View::e($searchFrom !== '' ? $searchFrom : '—') ?>
        to
        <?= View::e($printedOn) ?>
    </p>
    <p class="disclaimer">The Public record Items reported may have been paid, terminated, vacated or released prior to today’s' date.</p>
    <p class="disclaimer">The report. Discrepancies / short comings in the report if any, must be reported in writing to Company within 7 days from date of acknowledgement/receipt else it will be considered as correct.</p>
</div>

<?php if (!$charges && !$chargeSections): ?>
    <div class="charge-page">
        <h2>SUMMARY OF CHARGES</h2>
        <p class="charge-company"><?= View::e((string) $company['CompanyName']) ?></p>
        <p>No charges on record.</p>
        <?php if (trim((string) ($company['ChargeRemarks'] ?? '')) !== ''): ?>
            <p><?= View::e((string) $company['ChargeRemarks']) ?></p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php foreach ($chargeSections as $section): ?>
    <div class="charge-page">
        <h2><?= View::e($section['title']) ?></h2>
        <p class="charge-company"><?= View::e((string) $company['CompanyName']) ?></p>
        <?php if (!$section['groups'] || (count($section['groups']) === 1 && !reset($section['groups']))): ?>
            <p>No charges on record.</p>
        <?php endif; ?>
        <?php foreach ($section['groups'] as $groupTitle => $groupCharges): ?>
            <?php if ($section['type'] !== 'date'): ?>
                <h3><?= View::e((string) $groupTitle) ?></h3>
            <?php endif; ?>
            <?php if ($section['type'] === 'security'): ?>
                <table class="grid charges">
                    <thead>
                    <tr>
                        <th>Sr. #</th>
                        <th>Instrument Date</th>
                        <th>Registration Date</th>
                        <th>Bank/Financial Institution</th>
                        <th>Amount</th>
                        <th>Remarks</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$groupCharges): ?>
                        <tr><td colspan="6">No charges on record.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($groupCharges as $charge): ?>
                        <tr>
                            <td><?= (int) $charge['SrNo'] ?></td>
                            <td><?= View::e($dateShort($charge['DateOfInstrument'] ?? '')) ?></td>
                            <td><?= View::e($dateShort($charge['DateOfCertificate'] ?? '')) ?></td>
                            <td><?= View::e($blank($charge['BankName'] ?? '', 'Unspecified Bank')) ?></td>
                            <td class="num"><?= View::e($money($charge['Amount'] ?? null)) ?></td>
                            <td><?= View::e($blank($charge['Remarks'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <table class="grid charges">
                    <thead>
                    <tr>
                        <th>Sr. #</th>
                        <?php if ($section['type'] === 'date'): ?>
                            <th>Name of Bank</th>
                        <?php endif; ?>
                        <th>Date and Description of each Instrument</th>
                        <th>Amount</th>
                        <th>Short Particulars of property charged, mortgaged etc.</th>
                        <th>Remarks</th>
                        <th>Date of Certificate</th>
                        <?php if ($section['type'] === 'date'): ?>
                            <th>Satisfied</th>
                        <?php endif; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$groupCharges): ?>
                        <tr><td colspan="<?= $section['type'] === 'date' ? 8 : 6 ?>">No charges on record.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($groupCharges as $charge): ?>
                        <?php
                        $instrument = trim(
                            $blank($charge['Form'] ?? '') . ' '
                            . $blank($charge['DescriptionOfInstrument'] ?? '')
                            . (($charge['DateOfInstrument'] ?? '') !== '' ? ' Dated ' . $dateShort($charge['DateOfInstrument']) : '')
                        );
                        ?>
                        <tr>
                            <td><?= (int) $charge['SrNo'] ?></td>
                            <?php if ($section['type'] === 'date'): ?>
                                <td><?= View::e($blank($charge['BankName'] ?? '', 'Unspecified Bank')) ?></td>
                            <?php endif; ?>
                            <td><?= View::e($instrument !== '' ? $instrument : '—') ?></td>
                            <td class="num"><?= View::e($money($charge['Amount'] ?? null)) ?></td>
                            <td><?= View::e($blank($charge['ParticularsOfProperty'] ?? '')) ?></td>
                            <td><?= View::e($blank($charge['Remarks'] ?? '')) ?></td>
                            <td><?= View::e($dateShort($charge['DateOfCertificate'] ?? '')) ?></td>
                            <?php if ($section['type'] === 'date'): ?>
                                <td><?= View::e($dateShort($charge['DateSatisfied'] ?? '')) ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if (trim((string) ($company['ChargeRemarks'] ?? '')) !== ''): ?>
            <p class="charge-remarks"><strong>Remarks:</strong> <?= View::e((string) $company['ChargeRemarks']) ?></p>
        <?php endif; ?>
        <p class="disclaimer">The search report is based on the documents and information available in the records of the subject company at the SECP, at the time of compilation of Report, cases in which report any part-file is missing will not be part of the report. Discrepancies/ shortcomings in the report if any must be reported in writing to company within 7 days from date of acknowledgement/receipt else it will be considered as correct</p>
    </div>
<?php endforeach; ?>

</body>
</html>
