<?php
use Velox\View;
/** @var array<int, array<string,mixed>> $charges */
/** @var string $q */
/** @var int $page */
/** @var int $pages */
/** @var int $total */
/** @var array{type:string,message:string}|null $flash */

$money = static function ($value): string {
    if ($value === null || $value === '') {
        return '—';
    }
    return number_format((float) $value, 2);
};
?>
<?php if (!empty($flash)): ?>
    <div class="flash flash-<?= View::e($flash['type']) ?>"><?= View::e($flash['message']) ?></div>
<?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>All charges</h2>
            <div class="muted"><?= number_format($total) ?> records</div>
        </div>
        <div class="panel-head-actions">
            <a class="btn btn-accent" href="/charges/create">Add charge</a>
            <form class="search-form" method="get" action="/charges">
                <input type="search" name="q" value="<?= View::e($q) ?>" placeholder="Search charge, company, property">
                <button class="btn btn-primary" type="submit">Search</button>
            </form>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data">
            <thead>
            <tr>
                <th>Sr</th>
                <th>Company</th>
                <th>Instrument date</th>
                <th>Description</th>
                <th>Amount</th>
                <th>Name of Bank</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$charges): ?>
                <tr><td colspan="7" class="muted">No charges match your search.</td></tr>
            <?php endif; ?>
            <?php foreach ($charges as $row): ?>
                <tr>
                    <td><?= (int) $row['SrNo'] ?></td>
                    <td>
                        <a class="link-view" href="/companies/<?= (int) $row['CompanyID'] ?>?tab=charges">
                            <?= View::e((string) $row['CompanyName']) ?>
                        </a>
                        <div class="muted"><?= View::e((string) $row['RegistrationNo']) ?></div>
                    </td>
                    <td><?= View::e((string) ($row['DateOfInstrument'] ?? '—')) ?></td>
                    <td>
                        <a class="link-view" href="/charges/<?= (int) $row['ChargeID'] ?>">
                            <?php
                            $chargeLabel = trim((string) ($row['DescriptionOfInstrument'] ?? ''));
                            if ($chargeLabel === '') {
                                $chargeLabel = trim((string) ($row['PropertyCharges'] ?? ''));
                            }
                            if ($chargeLabel === '') {
                                $chargeLabel = trim((string) ($row['BankName'] ?? ''));
                            }
                            echo View::e(mb_strimwidth($chargeLabel !== '' ? $chargeLabel : '—', 0, 80, '…'));
                            ?>
                        </a>
                    </td>
                    <td><?= View::e($money($row['Amount'] ?? null)) ?></td>
                    <td><?= View::e((string) (($row['BankName'] ?? '') !== '' ? $row['BankName'] : ($row['BankType'] ?? '—'))) ?></td>
                    <td class="actions-cell">
                        <a class="btn-link btn-link-view" href="/charges/<?= (int) $row['ChargeID'] ?>">Open</a>
                        <a class="btn-link" href="/charges/<?= (int) $row['ChargeID'] ?>/edit">Edit</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="pager">
        <div class="muted">Page <?= (int) $page ?> of <?= (int) $pages ?></div>
        <div style="display:flex;gap:0.5rem">
            <?php if ($page > 1): ?>
                <a class="btn btn-ghost" href="/charges?q=<?= urlencode($q) ?>&page=<?= $page - 1 ?>">Previous</a>
            <?php endif; ?>
            <?php if ($page < $pages): ?>
                <a class="btn btn-ghost" href="/charges?q=<?= urlencode($q) ?>&page=<?= $page + 1 ?>">Next</a>
            <?php endif; ?>
        </div>
    </div>
</section>
