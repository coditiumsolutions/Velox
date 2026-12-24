<?php
use Velox\View;
/** @var array<string, mixed> $company */
/** @var list<array<string, mixed>> $directors */
/** @var list<array<string, mixed>> $shareholders */
/** @var list<array<string, mixed>> $charges */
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
$shares = static function ($value): string {
    if ($value === null || $value === '') {
        return '';
    }
    return number_format((float) $value, 0);
};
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
<div class="report-toolbar no-print">
    <a class="btn btn-ghost" href="/reports">← Back to reports</a>
    <span>
        <a class="btn btn-ghost" href="/reports/<?= (int) $company['CompanyID'] ?>/pdf" target="_blank" rel="noopener">PDF</a>
        <button class="btn btn-accent" type="button" onclick="window.print()">Print report</button>
    </span>
</div>

<article class="secp-report">
    <header class="secp-report-head">
        <h1>SEARCH REPORT</h1>
        <p>FROM THE COMPANY'S RECORDS AT SECURITIES &amp; EXCHANGE COMMISSION OF PAKISTAN</p>
    </header>

    <section class="secp-box">
        <p class="secp-printed"><strong>DATE PRINTED</strong> <?= View::e($printedOn) ?></p>
        <p class="secp-company-name"><strong><u>NAME OF COMPANY:</u></strong> <strong><?= View::e((string) $company['CompanyName']) ?></strong></p>

        <p class="secp-section-title"><u>REGISTERED OFFICE</u></p>
        <p class="secp-office">Office: <?= View::e($blank($company['RegisteredAddress'] ?? '')) ?></p>
        <p><strong>Province:</strong> <?= View::e($blank($company['Province'] ?? '')) ?></p>
        <p><strong>Date of Incorporation:</strong> <?= View::e($dateShort($company['DateOfIncorporation'] ?? '')) ?></p>
        <p class="secp-split">
            <span><strong>Registration Number:</strong> <?= View::e($blank($company['RegistrationNo'] ?? '')) ?></span>
            <span><strong>Line of Business</strong> <?= View::e($blank($company['NatureOfBusiness'] ?? '')) ?></span>
        </p>
        <p><strong>Date of Last Form A:</strong> <?= View::e($dateShort($company['LatestFormADate'] ?? '')) ?></p>
        <p><strong>Date of Last Form 9:</strong> <?= View::e($dateShort($company['LatestForm29Date'] ?? '')) ?></p>

        <p class="secp-capital">
            <strong>AUTHORIZE CAPITAL</strong>
            Rs. <?= View::e($money($company['AuthorizedCapital'] ?? null)) ?>/-
            <strong>DIVIDED INTO</strong> <?= View::e($shares($company['TotalShares'] ?? null)) ?>
            <strong>SHARES @</strong> RS.<?= View::e($authorizedRate !== '' ? $authorizedRate . '/-' : '') ?>
        </p>
        <p class="secp-capital">
            <strong>PAID UP CAPITAL</strong>
            Rs. <?= View::e($money($company['PaidUpCapital'] ?? null)) ?>
            <strong>DIVIDED INTO</strong> <?= View::e($shares($company['SharesIssued'] ?? null)) ?>
            <strong>SHARES @</strong> RS.<?= View::e($paidUpRate !== '' ? $paidUpRate . '/-' : '') ?>
        </p>
        <p class="secp-split">
            <span><strong>CHIEF EXECUTIVE</strong> <?= View::e($blank($company['CEO'] ?? '', 'N/A')) ?></span>
            <span><strong>AUDITOR(s)</strong> <?= View::e($blank($company['AuditorName'] ?? '', 'N/A')) ?></span>
        </p>
        <p class="secp-split">
            <span><strong>LEGAL ADVISOR</strong> <?= View::e($blank($company['LegalAdvisor'] ?? '', 'N/A')) ?></span>
            <span><strong>SECRETARY</strong> <?= View::e($blank($company['CompanySecretary'] ?? '', 'N/A')) ?></span>
        </p>
        <p class="secp-section-title">DIRECTORS</p>
    </section>

    <table class="secp-directors">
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

    <section class="secp-box secp-box-bottom">
        <p class="secp-section-title"><u>Other Shares holders</u></p>
        <table class="secp-shareholders">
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

        <p class="secp-section-title"><u>CONTENT OF THE REPORT</u></p>
        <?php if (!$contents): ?>
            <p class="secp-content-item">&gt; No contents selected.</p>
        <?php endif; ?>
        <?php foreach ($contents as $content): ?>
            <p class="secp-content-item">&gt; <?= View::e($content) ?>.</p>
        <?php endforeach; ?>

        <p class="secp-search-range">
            Search conducted on charges from:
            <?= View::e($searchFrom !== '' ? $searchFrom : '—') ?>
            to
            <?= View::e($printedOn) ?>
        </p>
        <p class="secp-disclaimer">The Public record Items reported may have been paid, terminated, vacated or released prior to today’s' date.</p>
        <p class="secp-disclaimer">The report. Discrepancies / short comings in the report if any, must be reported in writing to Company within 7 days from date of acknowledgement/receipt else it will be considered as correct.</p>
    </section>
</article>

<?php if (!$charges && !$chargeSections): ?>
    <article class="secp-report secp-charge-page">
        <h2>SUMMARY OF CHARGES</h2>
        <p class="secp-charge-company"><?= View::e((string) $company['CompanyName']) ?></p>
        <p>No charges on record.</p>
        <?php if (trim((string) ($company['ChargeRemarks'] ?? '')) !== ''): ?>
            <p><?= View::e((string) $company['ChargeRemarks']) ?></p>
        <?php endif; ?>
    </article>
<?php endif; ?>

<?php foreach ($chargeSections as $section): ?>
    <article class="secp-report secp-charge-page">
        <h2><?= View::e($section['title']) ?></h2>
        <p class="secp-charge-company"><?= View::e((string) $company['CompanyName']) ?></p>
        <?php if (!$section['groups'] || (count($section['groups']) === 1 && !reset($section['groups']))): ?>
            <p>No charges on record.</p>
        <?php endif; ?>
        <?php foreach ($section['groups'] as $groupTitle => $groupCharges): ?>
            <?php if ($section['type'] !== 'date'): ?>
                <h3><?= View::e((string) $groupTitle) ?></h3>
            <?php endif; ?>
            <?php if ($section['type'] === 'security'): ?>
                <table class="secp-charges">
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
                <table class="secp-charges">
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
            <p class="secp-charge-remarks"><strong>Remarks:</strong> <?= View::e((string) $company['ChargeRemarks']) ?></p>
        <?php endif; ?>
        <p class="secp-disclaimer">The search report is based on the documents and information available in the records of the subject company at the SECP, at the time of compilation of Report, cases in which report any part-file is missing will not be part of the report. Discrepancies/ shortcomings in the report if any must be reported in writing to company within 7 days from date of acknowledgement/receipt else it will be considered as correct</p>
    </article>
<?php endforeach; ?>
