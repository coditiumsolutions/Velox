<?php
use Velox\View;
/** @var array<int, array<string,mixed>> $reports */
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

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Company reports</h2>
            <div class="muted"><?= number_format($total) ?> records</div>
        </div>
        <div class="panel-head-actions">
            <form class="search-form" method="get" action="/reports">
                <input type="search" name="q" value="<?= View::e($q) ?>" placeholder="Search company or reg. no">
                <button class="btn btn-primary" type="submit">Search</button>
            </form>
            <form id="generate-report-form" method="get" action="/reports">
                <button class="btn btn-accent" type="submit">Generate Report</button>
            </form>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data reports-table">
            <thead>
            <tr>
                <th class="col-select">Select</th>
                <th>Company</th>
                <th>Incorporated</th>
                <th>Directors</th>
                <th>ShareHolders</th>
                <th>Charges</th>
                <th>Authorized</th>
                <th>Paid-up</th>
                <th>Form A</th>
                <th>Form 29</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$reports): ?>
                <tr><td colspan="10" class="muted">No reports match your search.</td></tr>
            <?php endif; ?>
            <?php foreach ($reports as $row): ?>
                <tr class="report-row" data-company-id="<?= (int) $row['CompanyID'] ?>">
                    <td class="col-select">
                        <input type="radio" name="company_id" value="<?= (int) $row['CompanyID'] ?>" form="generate-report-form" aria-label="Select <?= View::e((string) $row['CompanyName']) ?>">
                    </td>
                    <td>
                        <a class="link-view" href="/companies/<?= (int) $row['CompanyID'] ?>?tab=reportpage">
                            <?= View::e((string) $row['CompanyName']) ?>
                        </a>
                        <div class="muted"><?= View::e((string) $row['RegistrationNo']) ?></div>
                    </td>
                    <td><?= View::e((string) ($row['DateOfIncorporation'] ?? '—')) ?></td>
                    <td><?= (int) $row['DirectorCount'] ?></td>
                    <td><?= (int) ($row['ShareholderCount'] ?? 0) ?></td>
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
<script>
(() => {
  const form = document.getElementById('generate-report-form');
  const rows = document.querySelectorAll('.report-row');
  if (!form) return;

  const selectRow = (row) => {
    const radio = row.querySelector('input[type="radio"]');
    if (!radio) return;
    radio.checked = true;
    rows.forEach((item) => item.classList.toggle('is-selected', item === row));
  };

  rows.forEach((row) => {
    row.addEventListener('click', (event) => {
      if (event.target.closest('a')) return;
      selectRow(row);
    });
  });

  form.addEventListener('submit', (event) => {
    const selected = document.querySelector('input[name="company_id"]:checked');
    if (!selected) {
      event.preventDefault();
      alert('Select a company row to generate the report.');
      return;
    }
    form.action = '/reports/' + selected.value;
  });
})();
</script>
