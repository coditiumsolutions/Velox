<?php
use Velox\View;
/** @var array<string,mixed> $director */
/** @var array{type:string,message:string}|null $flash */
?>
<?php if (!empty($flash)): ?>
    <div class="flash flash-<?= View::e($flash['type']) ?>"><?= View::e($flash['message']) ?></div>
<?php endif; ?>

<section class="panel company-record-panel director-record-panel">
    <div class="panel-head">
        <div>
            <h2><?= View::e((string) $director['DirectorName']) ?></h2>
            <div class="muted">
                <a class="link-view" href="/companies/<?= (int) $director['CompanyID'] ?>?tab=directors">
                    <?= View::e((string) $director['CompanyName']) ?>
                </a>
                · Reg. No <?= View::e((string) $director['RegistrationNo']) ?>
            </div>
        </div>
        <a class="btn btn-ghost" href="/directors">← Back</a>
    </div>

    <div class="record-actions">
        <a class="btn btn-accent" href="/directors/<?= (int) $director['DirectorID'] ?>/edit">Edit</a>
        <form method="post" action="/directors/<?= (int) $director['DirectorID'] ?>/delete" class="inline-form" onsubmit="return confirm('Delete this director?');">
            <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
            <button type="submit" class="btn btn-ghost btn-danger-outline">Delete</button>
        </form>
    </div>

    <div class="detail-grid">
        <dl class="kv">
            <dt>Director name</dt>
            <dd><?= View::e((string) $director['DirectorName']) ?></dd>
            <dt>Company</dt>
            <dd><?= View::e((string) $director['CompanyName']) ?></dd>
            <dt>Director type</dt>
            <dd><?= View::e((string) ($director['DirectorType'] ?? '—')) ?></dd>
            <dt>CNIC / PPN No</dt>
            <dd><?= View::e((string) ($director['CNICNumber'] ?? '—')) ?></dd>
            <dt>Address</dt>
            <dd><?= View::e((string) ($director['Address'] ?? '—')) ?></dd>
        </dl>
        <dl class="kv">
            <dt>Date of appointment</dt>
            <dd><?= View::e((string) ($director['DateOfAppointment'] ?? '—')) ?></dd>
            <dt>Date of resignation</dt>
            <dd><?= View::e((string) ($director['DateOfResignation'] ?? '—')) ?></dd>
            <dt>Number of shares</dt>
            <dd><?= View::e(number_format((float) ($director['NoOfShares'] ?? 0))) ?></dd>
        </dl>
    </div>
</section>
