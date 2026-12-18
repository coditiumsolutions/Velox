<?php
use Velox\View;
/** @var array<int, array<string,mixed>> $companies */
/** @var string $q */
/** @var int $page */
/** @var int $pages */
/** @var int $total */
/** @var array{type:string,message:string}|null $flash */

$money = static function ($value): string {
    if ($value === null || $value === '') {
        return '—';
    }
    return number_format((float) $value, 0);
};
?>
<?php if (!empty($flash)): ?>
    <div class="flash flash-<?= View::e($flash['type']) ?>"><?= View::e($flash['message']) ?></div>
<?php endif; ?>

<section class="panel companies-panel">
    <div class="panel-head">
        <div>
            <h2>All companies</h2>
            <div class="muted"><?= number_format($total) ?> records</div>
        </div>
        <div class="panel-head-actions">
            <form class="search-form" method="get" action="/companies">
                <input type="search" name="q" value="<?= View::e($q) ?>" placeholder="Search name, reg. no, address">
                <button class="btn btn-primary" type="submit">Search</button>
            </form>
            <a class="btn btn-accent" href="/companies/create">New Record</a>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data companies-grid">
            <thead>
            <tr>
                <th>Registration</th>
                <th>Company</th>
                <th>Registered office</th>
                <th>Incorporated</th>
                <th>Paid-up</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$companies): ?>
                <tr><td colspan="6" class="muted">No companies match your search.</td></tr>
            <?php endif; ?>
            <?php foreach ($companies as $row): ?>
                <tr>
                    <td><?= View::e((string) $row['RegistrationNo']) ?></td>
                    <td><a class="link-view" href="/companies/<?= (int) $row['CompanyID'] ?>"><?= View::e((string) $row['CompanyName']) ?></a></td>
                    <td><?= View::e(mb_strimwidth((string) $row['RegisteredAddress'], 0, 70, '…')) ?></td>
                    <td><?= View::e((string) ($row['DateOfIncorporation'] ?? '—')) ?></td>
                    <td><?= View::e($money($row['PaidUpCapital'] ?? null)) ?></td>
                    <td class="actions-cell">
                        <a class="btn-link btn-link-view" href="/companies/<?= (int) $row['CompanyID'] ?>">View</a>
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
                <a class="btn btn-ghost" href="/companies?q=<?= urlencode($q) ?>&page=<?= $page - 1 ?>">Previous</a>
            <?php endif; ?>
            <?php if ($page < $pages): ?>
                <a class="btn btn-ghost" href="/companies?q=<?= urlencode($q) ?>&page=<?= $page + 1 ?>">Next</a>
            <?php endif; ?>
        </div>
    </div>
</section>
