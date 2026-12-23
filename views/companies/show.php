<?php
use Velox\View;
/** @var array<string,mixed> $company */
/** @var array<int, array<string,mixed>> $directors */
/** @var array<int, array<string,mixed>> $charges */
/** @var array<int, array<string,mixed>> $shareholders */
/** @var list<array{ConfigID:int|string,ConfigValue:string}> $contentOptions */
/** @var list<int> $selectedContentIds */

$money = static function ($value): string {
    if ($value === null || $value === '') {
        return '—';
    }
    return number_format((float) $value, 2);
};

/** @var array{type:string,message:string}|null $flash */
$tab = strtolower((string) ($_GET['tab'] ?? 'overview'));
if (!in_array($tab, ['overview', 'directors', 'shareholders', 'charges', 'reports', 'contextreport'], true)) {
    $tab = 'overview';
}
$contentOptions = $contentOptions ?? [];
$selectedContentIds = $selectedContentIds ?? [];
$shareholders = $shareholders ?? [];
?>
<?php if (!empty($flash)): ?>
    <div class="flash flash-<?= View::e($flash['type']) ?>"><?= View::e($flash['message']) ?></div>
<?php endif; ?>

<section class="panel company-record-panel">
    <div class="panel-head">
        <div>
            <h2><?= View::e((string) $company['CompanyName']) ?></h2>
            <div class="muted">Reg. No <?= View::e((string) $company['RegistrationNo']) ?></div>
        </div>
        <div class="record-actions">
            <a class="btn btn-accent" href="/companies/<?= (int) $company['CompanyID'] ?>/edit">Edit</a>
            <form method="post" action="/companies/<?= (int) $company['CompanyID'] ?>/delete" class="inline-form" onsubmit="return confirm('Delete this company and related records?');">
                <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
                <button type="submit" class="btn btn-ghost btn-danger-outline">Delete</button>
            </form>
            <a class="btn btn-ghost" href="/companies">← Back</a>
        </div>
    </div>
    <nav class="tabs">
        <a class="<?= $tab === 'overview' ? 'active' : '' ?>" href="?tab=overview">Overview</a>
        <a class="<?= $tab === 'directors' ? 'active' : '' ?>" href="?tab=directors">Directors (<?= count($directors) ?>)</a>
        <a class="<?= $tab === 'shareholders' ? 'active' : '' ?>" href="?tab=shareholders">Other ShareHolders (<?= count($shareholders) ?>)</a>
        <a class="<?= $tab === 'charges' ? 'active' : '' ?>" href="?tab=charges">Charges (<?= count($charges) ?>)</a>
        <a class="<?= $tab === 'reports' ? 'active' : '' ?>" href="?tab=reports">Reports</a>
        <a class="<?= $tab === 'contextreport' ? 'active' : '' ?>" href="?tab=contextreport">ContextReport</a>
    </nav>

    <?php if ($tab === 'overview'): ?>
        <div class="detail-grid company-overview-grid">
            <dl class="kv">
                <dt>Registered office</dt>
                <dd><?= View::e((string) $company['RegisteredAddress']) ?></dd>
                <dt>Province</dt>
                <dd><?= View::e((string) ($company['Province'] ?? '—')) ?></dd>
                <dt>Date of incorporation</dt>
                <dd><?= View::e((string) ($company['DateOfIncorporation'] ?? '—')) ?></dd>
                <dt>Line of business</dt>
                <dd><?= View::e((string) ($company['NatureOfBusiness'] ?? '—')) ?></dd>
                <dt>Chief executive</dt>
                <dd><?= View::e((string) ($company['CEO'] ?? '—')) ?></dd>
                <dt>Company secretary</dt>
                <dd><?= View::e((string) ($company['CompanySecretary'] ?? '—')) ?></dd>
            </dl>
            <dl class="kv">
                <dt>Authorized capital</dt>
                <dd><?= View::e($money($company['AuthorizedCapital'] ?? null)) ?></dd>
                <dt>Divided into</dt>
                <dd><?= View::e($company['TotalShares'] !== null ? number_format((float) $company['TotalShares']) : '—') ?></dd>
                <dt>Share</dt>
                <dd><?= View::e($money($company['ParValue'] ?? null)) ?></dd>
                <dt>Paid-up capital</dt>
                <dd><?= View::e($money($company['PaidUpCapital'] ?? null)) ?></dd>
                <dt>Divided into paid-up</dt>
                <dd><?= View::e($company['SharesIssued'] !== null ? number_format((float) $company['SharesIssued']) : '—') ?></dd>
                <dt>Share paid-up</dt>
                <dd><?= View::e($money($company['SharePaidUp'] ?? null)) ?></dd>
                <dt>Auditor</dt>
                <dd><?= View::e((string) ($company['AuditorName'] ?? '—')) ?></dd>
            </dl>
        </div>
    <?php elseif ($tab === 'directors'): ?>
        <div class="directors-toolbar">
            <a class="btn btn-accent" href="/directors/create?company_id=<?= (int) $company['CompanyID'] ?>">Add director</a>
        </div>
        <div class="table-wrap">
            <table class="data directors-table">
                <thead>
                <tr>
                    <th class="col-no">No</th>
                    <th>Name</th>
                    <th>Address</th>
                    <th>Appointed</th>
                    <th>Shares</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$directors): ?>
                    <tr><td colspan="6" class="muted">No directors on record.</td></tr>
                <?php endif; ?>
                <?php foreach ($directors as $index => $row): ?>
                    <tr>
                        <td class="col-no"><?= $index + 1 ?></td>
                        <td>
                            <a class="link-view" href="/directors/<?= (int) $row['DirectorID'] ?>">
                                <?= View::e((string) $row['DirectorName']) ?>
                            </a>
                        </td>
                        <td><?= View::e((string) ($row['Address'] ?? '—')) ?></td>
                        <td><?= View::e((string) ($row['DateOfAppointment'] ?? '—')) ?></td>
                        <td><?= View::e(number_format((float) ($row['NoOfShares'] ?? 0))) ?></td>
                        <td class="actions-cell">
                            <a class="btn-link btn-link-view" href="/directors/<?= (int) $row['DirectorID'] ?>">Open</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($tab === 'shareholders'): ?>
        <div class="directors-toolbar">
            <a class="btn btn-accent" href="/shareholders/create?company_id=<?= (int) $company['CompanyID'] ?>">Add Share Holder</a>
        </div>
        <div class="table-wrap">
            <table class="data shareholders-table">
                <thead>
                <tr>
                    <th class="col-no">No</th>
                    <th>Share Holder Name</th>
                    <th>Number of Shares</th>
                    <th>Father / Husband Name</th>
                    <th>CNIC / PPN No</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$shareholders): ?>
                    <tr><td colspan="6" class="muted">No other shareholders on record.</td></tr>
                <?php endif; ?>
                <?php foreach ($shareholders as $index => $row): ?>
                    <tr>
                        <td class="col-no"><?= $index + 1 ?></td>
                        <td>
                            <a class="link-view" href="/shareholders/<?= (int) $row['ShareholderID'] ?>">
                                <?= View::e((string) $row['ShareholderName']) ?>
                            </a>
                        </td>
                        <td><?= View::e((string) (int) ($row['NoOfShares'] ?? 0)) ?></td>
                        <td><?= View::e((string) ($row['FatherOrHusbandName'] ?? '—')) ?></td>
                        <td><?= View::e((string) ($row['CNICNumber'] ?? '—')) ?></td>
                        <td class="actions-cell">
                            <a class="btn-link btn-link-view" href="/shareholders/<?= (int) $row['ShareholderID'] ?>">Open</a>
                            <a class="btn-link" href="/shareholders/<?= (int) $row['ShareholderID'] ?>/edit">Edit</a>
                            <form method="post" action="/shareholders/<?= (int) $row['ShareholderID'] ?>/delete" class="inline-form" onsubmit="return confirm('Delete this shareholder?');">
                                <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
                                <button type="submit" class="btn-link btn-link-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($tab === 'charges'): ?>
        <div class="directors-toolbar">
            <a class="btn btn-accent" href="/charges/create?company_id=<?= (int) $company['CompanyID'] ?>">Add charge</a>
        </div>
        <div class="table-wrap">
            <table class="data charges-table">
                <thead>
                <tr>
                    <th>Sr</th>
                    <th>Instrument date</th>
                    <th>Description</th>
                    <th>Certificate</th>
                    <th>Amount</th>
                    <th>Particulars</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$charges): ?>
                    <tr><td colspan="7" class="muted">No charges on record.</td></tr>
                <?php endif; ?>
                <?php foreach ($charges as $row): ?>
                    <tr>
                        <td><?= (int) $row['SrNo'] ?></td>
                        <td><?= View::e((string) ($row['DateOfInstrument'] ?? '—')) ?></td>
                        <td>
                            <a class="link-view" href="/charges/<?= (int) $row['ChargeID'] ?>">
                                <?= View::e((string) ($row['DescriptionOfInstrument'] ?? '—')) ?>
                            </a>
                        </td>
                        <td><?= View::e((string) ($row['DateOfCertificate'] ?? '—')) ?></td>
                        <td><?= View::e($money($row['Amount'] ?? null)) ?></td>
                        <td><?= View::e(mb_strimwidth((string) ($row['ParticularsOfProperty'] ?? '—'), 0, 120, '…')) ?></td>
                        <td class="actions-cell">
                            <a class="btn-link btn-link-view" href="/charges/<?= (int) $row['ChargeID'] ?>">Open</a>
                            <a class="btn-link" href="/charges/<?= (int) $row['ChargeID'] ?>/edit">Edit</a>
                            <form method="post" action="/charges/<?= (int) $row['ChargeID'] ?>/delete" class="inline-form" onsubmit="return confirm('Delete this charge?');">
                                <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
                                <button type="submit" class="btn-link btn-link-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($tab === 'contextreport'): ?>
        <form class="context-report-panel" method="post" action="/companies/<?= (int) $company['CompanyID'] ?>/context-report">
            <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
            <div class="context-report-head">
                <h3>Content of the report</h3>
                <div class="muted">Select one or more contents for this company.</div>
            </div>
            <div class="context-report-list">
                <?php if (!$contentOptions): ?>
                    <div class="muted">No contents configured. Add values in Setup → Configs where key is contents.</div>
                <?php endif; ?>
                <?php foreach ($contentOptions as $option): ?>
                    <?php $configId = (int) $option['ConfigID']; ?>
                    <label class="context-report-item">
                        <input type="checkbox" name="contents[]" value="<?= $configId ?>"
                            <?= in_array($configId, $selectedContentIds, true) ? 'checked' : '' ?>>
                        <span><?= View::e((string) $option['ConfigValue']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="form-actions">
                <button class="btn btn-accent" type="submit">Save contents</button>
            </div>
        </form>
    <?php else: ?>
        <div class="directors-toolbar" style="gap:0.6rem;flex-wrap:wrap">
            <a class="btn btn-accent" href="/reports/<?= (int) $company['CompanyID'] ?>/pdf/file" target="_blank" rel="noopener">Open PDF</a>
            <a class="btn btn-ghost" href="/reports/<?= (int) $company['CompanyID'] ?>/pdf/file?download=1">Download</a>
            <a class="btn btn-ghost" href="/reports/<?= (int) $company['CompanyID'] ?>" target="_blank" rel="noopener">HTML report</a>
        </div>
        <div class="detail-grid company-reports-grid">
            <dl class="kv">
                <dt>Directors on record</dt>
                <dd><?= count($directors) ?></dd>
                <dt>Other shareholders on record</dt>
                <dd><?= count($shareholders) ?></dd>
                <dt>Charges on record</dt>
                <dd><?= count($charges) ?></dd>
                <dt>Date of last Form A</dt>
                <dd><?= View::e((string) ($company['LatestFormADate'] ?? '—')) ?></dd>
                <dt>Date of last Form 29/9</dt>
                <dd><?= View::e((string) ($company['LatestForm29Date'] ?? '—')) ?></dd>
            </dl>
            <dl class="kv">
                <dt>Legal advisor</dt>
                <dd><?= View::e((string) ($company['LegalAdvisor'] ?? '—')) ?></dd>
                <dt>Auditor</dt>
                <dd><?= View::e((string) ($company['AuditorName'] ?? '—')) ?></dd>
                <dt>Authorized capital</dt>
                <dd><?= View::e($money($company['AuthorizedCapital'] ?? null)) ?></dd>
                <dt>Paid-up capital</dt>
                <dd><?= View::e($money($company['PaidUpCapital'] ?? null)) ?></dd>
            </dl>
        </div>
    <?php endif; ?>
</section>
