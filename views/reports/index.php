<?php
use Velox\View;
/** @var array<int, array<string,mixed>> $reports */
/** @var string $q */
/** @var int $page */
/** @var int $pages */
/** @var int $total */

$money = static function ($value): string {
    if ($value === null || $value === '') {
        return '—';
    }
    return number_format((float) $value, 0);
};
?>
<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Company reports</h2>
            <div class="muted"><?= number_format($total) ?> records</div>
        </div>
        <form class="search-form" method="get" action="/reports">
            <input type="search" name="q" value="<?= View::e($q) ?>" placeholder="Search company or reg. no">
            <button class="btn btn-primary" type="submit">Search</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="data">
            <thead>
            <tr>
                <th>Company</th>
                <th>Incorporated</th>
                <th>Directors</th>
                <th>Charges</th>
                <th>Authorized</th>
                <th>Paid-up</th>
                <th>Form A</th>
                <th>Form 29</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$reports): ?>
                <tr><td colspan="8" class="muted">No reports match your search.</td></tr>
            <?php endif; ?>
            <?php foreach ($reports as $row): ?>
                <tr>
                    <td>
                        <a class="link-view" href="/companies/<?= (int) $row['CompanyID'] ?>?tab=reports">
                            <?= View::e((string) $row['CompanyName']) ?>
                        </a>
                        <div class="muted"><?= View::e((string) $row['RegistrationNo']) ?></div>
                    </td>
                    <td><?= View::e((string) ($row['DateOfIncorporation'] ?? '—')) ?></td>
                    <td><?= (int) $row['DirectorCount'] ?></td>
                    <td><?= (int) $row['ChargeCount'] ?></td>
                    <td><?= View::e($money($row['AuthorizedCapital'] ?? null)) ?></td>
                    <td><?= View::e($money($row['PaidUpCapital'] ?? null)) ?></td>
                    <td><?= View::e((string) ($row['LatestFormADate'] ?? '—')) ?></td>
                    <td><?= View::e((string) ($row['LatestForm29Date'] ?? '—')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="pager">
        <div class="muted">Page <?= (int) $page ?> of <?= (int) $pages ?></div>
        <div style="display:flex;gap:0.5rem">
            <?php if ($page > 1): ?>
                <a class="btn btn-ghost" href="/reports?q=<?= urlencode($q) ?>&page=<?= $page - 1 ?>">Previous</a>
            <?php endif; ?>
            <?php if ($page < $pages): ?>
                <a class="btn btn-ghost" href="/reports?q=<?= urlencode($q) ?>&page=<?= $page + 1 ?>">Next</a>
            <?php endif; ?>
        </div>
    </div>
</section>
