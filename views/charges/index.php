<?php
use Velox\View;
/** @var array<int, array<string,mixed>> $charges */
/** @var string $q */
/** @var int $page */
/** @var int $pages */
/** @var int $total */

$money = static function ($value): string {
    if ($value === null || $value === '') {
        return '—';
    }
    return number_format((float) $value, 2);
};
?>
<section class="panel">
    <div class="panel-head">
        <div>
            <h2>All charges</h2>
            <div class="muted"><?= number_format($total) ?> records</div>
        </div>
        <form class="search-form" method="get" action="/charges">
            <input type="search" name="q" value="<?= View::e($q) ?>" placeholder="Search charge, company, property">
            <button class="btn btn-primary" type="submit">Search</button>
        </form>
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
                <th>Bank type</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$charges): ?>
                <tr><td colspan="6" class="muted">No charges match your search.</td></tr>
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
                    <td><?= View::e(mb_strimwidth((string) ($row['DescriptionOfInstrument'] ?? '—'), 0, 80, '…')) ?></td>
                    <td><?= View::e($money($row['Amount'] ?? null)) ?></td>
                    <td><?= View::e((string) ($row['BankType'] ?? '—')) ?></td>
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
