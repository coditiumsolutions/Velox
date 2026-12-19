<?php
use Velox\View;
/** @var array<int, array<string,mixed>> $directors */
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
            <h2>All directors</h2>
            <div class="muted"><?= number_format($total) ?> records</div>
        </div>
        <form class="search-form" method="get" action="/directors">
            <input type="search" name="q" value="<?= View::e($q) ?>" placeholder="Search director, CNIC / PPN No, company">
            <button class="btn btn-primary" type="submit">Search</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="data">
            <thead>
            <tr>
                <th>Director</th>
                <th>Company</th>
                <th>Type</th>
                <th>Appointed</th>
                <th>Shares</th>
                <th>CNIC / PPN No</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$directors): ?>
                <tr><td colspan="7" class="muted">No directors match your search.</td></tr>
            <?php endif; ?>
            <?php foreach ($directors as $row): ?>
                <tr>
                    <td>
                        <a class="link-view" href="/directors/<?= (int) $row['DirectorID'] ?>">
                            <?= View::e((string) $row['DirectorName']) ?>
                        </a>
                    </td>
                    <td>
                        <a class="link-view" href="/companies/<?= (int) $row['CompanyID'] ?>?tab=directors">
                            <?= View::e((string) $row['CompanyName']) ?>
                        </a>
                        <div class="muted"><?= View::e((string) $row['RegistrationNo']) ?></div>
                    </td>
                    <td><?= View::e((string) ($row['DirectorType'] ?? '—')) ?></td>
                    <td><?= View::e((string) ($row['DateOfAppointment'] ?? '—')) ?></td>
                    <td><?= View::e(number_format((float) ($row['NoOfShares'] ?? 0))) ?></td>
                    <td><?= View::e((string) ($row['CNICNumber'] ?? '—')) ?></td>
                    <td class="actions-cell">
                        <a class="btn-link btn-link-view" href="/directors/<?= (int) $row['DirectorID'] ?>">Open</a>
                        <a class="btn-link" href="/directors/<?= (int) $row['DirectorID'] ?>/edit">Edit</a>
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
                <a class="btn btn-ghost" href="/directors?q=<?= urlencode($q) ?>&page=<?= $page - 1 ?>">Previous</a>
            <?php endif; ?>
            <?php if ($page < $pages): ?>
                <a class="btn btn-ghost" href="/directors?q=<?= urlencode($q) ?>&page=<?= $page + 1 ?>">Next</a>
            <?php endif; ?>
        </div>
    </div>
</section>
