<?php
use Velox\View;
/** @var array<int, array<string,mixed>> $shareholders */
/** @var string $q */
/** @var int $page */
/** @var int $pages */
/** @var int $total */
/** @var array{type:string,message:string}|null $flash */
?>
<?php if (!empty($flash)): ?>
    <div class="flash flash-<?= View::e($flash['type']) ?>"><?= View::e($flash['message']) ?></div>
<?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>All other shareholders</h2>
            <div class="muted"><?= number_format($total) ?> records</div>
        </div>
        <div class="panel-head-actions">
            <a class="btn btn-accent" href="/shareholders/create">Add Share Holder</a>
            <form class="search-form" method="get" action="/shareholders">
                <input type="search" name="q" value="<?= View::e($q) ?>" placeholder="Search shareholder, CNIC / PPN No, company">
                <button class="btn btn-primary" type="submit">Search</button>
            </form>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data">
            <thead>
            <tr>
                <th>Share Holder Name</th>
                <th>Company</th>
                <th>Number of Shares</th>
                <th>Father / Husband Name</th>
                <th>CNIC / PPN No</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$shareholders): ?>
                <tr><td colspan="6" class="muted">No shareholders match your search.</td></tr>
            <?php endif; ?>
            <?php foreach ($shareholders as $row): ?>
                <tr>
                    <td>
                        <a class="link-view" href="/shareholders/<?= (int) $row['ShareholderID'] ?>">
                            <?= View::e((string) $row['ShareholderName']) ?>
                        </a>
                    </td>
                    <td>
                        <a class="link-view" href="/companies/<?= (int) $row['CompanyID'] ?>?tab=shareholders">
                            <?= View::e((string) $row['CompanyName']) ?>
                        </a>
                        <div class="muted"><?= View::e((string) $row['RegistrationNo']) ?></div>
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
    <div class="pager">
        <div class="muted">Page <?= (int) $page ?> of <?= (int) $pages ?></div>
        <div style="display:flex;gap:0.5rem">
            <?php if ($page > 1): ?>
                <a class="btn btn-ghost" href="/shareholders?q=<?= urlencode($q) ?>&page=<?= $page - 1 ?>">Previous</a>
            <?php endif; ?>
            <?php if ($page < $pages): ?>
                <a class="btn btn-ghost" href="/shareholders?q=<?= urlencode($q) ?>&page=<?= $page + 1 ?>">Next</a>
            <?php endif; ?>
        </div>
    </div>
</section>
