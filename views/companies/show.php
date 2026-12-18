<?php
use Velox\View;
/** @var array<string,mixed> $company */
/** @var array<int, array<string,mixed>> $directors */
/** @var array<int, array<string,mixed>> $charges */

$money = static function ($value): string {
    if ($value === null || $value === '') {
        return '—';
    }
    return number_format((float) $value, 2);
};

/** @var array{type:string,message:string}|null $flash */
$tab = (string) ($_GET['tab'] ?? 'overview');
if (!in_array($tab, ['overview', 'directors', 'charges', 'reports'], true)) {
    $tab = 'overview';
}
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
        <a class="btn btn-ghost" href="/companies">← Back</a>
    </div>
    <nav class="tabs">
        <a class="<?= $tab === 'overview' ? 'active' : '' ?>" href="?tab=overview">Overview</a>
        <a class="<?= $tab === 'directors' ? 'active' : '' ?>" href="?tab=directors">Directors (<?= count($directors) ?>)</a>
        <a class="<?= $tab === 'charges' ? 'active' : '' ?>" href="?tab=charges">Charges (<?= count($charges) ?>)</a>
        <a class="<?= $tab === 'reports' ? 'active' : '' ?>" href="?tab=reports">Reports</a>
    </nav>

    <div class="record-actions">
        <a class="btn btn-accent" href="/companies/<?= (int) $company['CompanyID'] ?>/edit">Edit</a>
        <form method="post" action="/companies/<?= (int) $company['CompanyID'] ?>/delete" class="inline-form" onsubmit="return confirm('Delete this company and related records?');">
            <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
            <button type="submit" class="btn btn-ghost btn-danger-outline">Delete</button>
        </form>
    </div>

    <?php if ($tab === 'overview'): ?>
        <div class="detail-grid">
            <dl class="kv">
                <dt>Registered address</dt>
                <dd><?= View::e((string) $company['RegisteredAddress']) ?></dd>
                <dt>Date of incorporation</dt>
                <dd><?= View::e((string) ($company['DateOfIncorporation'] ?? '—')) ?></dd>
                <dt>Nature of business</dt>
                <dd><?= View::e((string) ($company['NatureOfBusiness'] ?? '—')) ?></dd>
                <dt>CEO</dt>
                <dd><?= View::e((string) ($company['CEO'] ?? '—')) ?></dd>
                <dt>Company secretary</dt>
                <dd><?= View::e((string) ($company['CompanySecretary'] ?? '—')) ?></dd>
            </dl>
            <dl class="kv">
                <dt>Authorized capital</dt>
                <dd><?= View::e($money($company['AuthorizedCapital'] ?? null)) ?></dd>
                <dt>Paid-up capital</dt>
                <dd><?= View::e($money($company['PaidUpCapital'] ?? null)) ?></dd>
                <dt>Total shares</dt>
                <dd><?= View::e($company['TotalShares'] !== null ? number_format((float) $company['TotalShares']) : '—') ?></dd>
                <dt>Shares issued</dt>
                <dd><?= View::e($company['SharesIssued'] !== null ? number_format((float) $company['SharesIssued']) : '—') ?></dd>
                <dt>Auditor</dt>
                <dd><?= View::e((string) ($company['AuditorName'] ?? '—')) ?></dd>
            </dl>
        </div>
    <?php elseif ($tab === 'directors'): ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Address</th>
                    <th>Appointed</th>
                    <th>Shares</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$directors): ?>
                    <tr><td colspan="4" class="muted">No directors on record.</td></tr>
                <?php endif; ?>
                <?php foreach ($directors as $row): ?>
                    <tr>
                        <td><?= View::e((string) $row['DirectorName']) ?></td>
                        <td><?= View::e((string) ($row['Address'] ?? '—')) ?></td>
                        <td><?= View::e((string) ($row['DateOfAppointment'] ?? '—')) ?></td>
                        <td><?= View::e(number_format((float) ($row['NoOfShares'] ?? 0))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($tab === 'charges'): ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Sr</th>
                    <th>Instrument date</th>
                    <th>Description</th>
                    <th>Certificate</th>
                    <th>Particulars</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$charges): ?>
                    <tr><td colspan="5" class="muted">No charges on record.</td></tr>
                <?php endif; ?>
                <?php foreach ($charges as $row): ?>
                    <tr>
                        <td><?= (int) $row['SrNo'] ?></td>
                        <td><?= View::e((string) ($row['DateOfInstrument'] ?? '—')) ?></td>
                        <td><?= View::e((string) ($row['DescriptionOfInstrument'] ?? '—')) ?></td>
                        <td><?= View::e((string) ($row['DateOfCertificate'] ?? '—')) ?></td>
                        <td><?= View::e(mb_strimwidth((string) ($row['ParticularsOfProperty'] ?? '—'), 0, 120, '…')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="detail-grid">
            <dl class="kv">
                <dt>Directors on record</dt>
                <dd><?= count($directors) ?></dd>
                <dt>Charges on record</dt>
                <dd><?= count($charges) ?></dd>
                <dt>Latest Form A</dt>
                <dd><?= View::e((string) ($company['LatestFormADate'] ?? '—')) ?></dd>
                <dt>Latest Form 29</dt>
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
