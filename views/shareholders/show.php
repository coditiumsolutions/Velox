<?php
use Velox\View;
/** @var array<string,mixed> $shareholder */
/** @var array{type:string,message:string}|null $flash */

$show = static function ($value): string {
    $text = trim((string) ($value ?? ''));
    return $text === '' ? '—' : $text;
};
$shares = (string) (int) ($shareholder['NoOfShares'] ?? 0);
?>
<?php if (!empty($flash)): ?>
    <div class="flash flash-<?= View::e($flash['type']) ?>"><?= View::e($flash['message']) ?></div>
<?php endif; ?>

<section class="panel company-record-panel shareholder-record-panel">
    <div class="panel-head">
        <div>
            <h2><?= View::e((string) $shareholder['ShareholderName']) ?></h2>
            <div class="muted">
                <a class="link-view" href="/companies/<?= (int) $shareholder['CompanyID'] ?>?tab=shareholders">
                    <?= View::e((string) $shareholder['CompanyName']) ?>
                </a>
                · Reg. No <?= View::e((string) $shareholder['RegistrationNo']) ?>
            </div>
        </div>
        <a class="btn btn-ghost" href="/companies/<?= (int) $shareholder['CompanyID'] ?>?tab=shareholders">← Back</a>
    </div>

    <div class="record-actions">
        <a class="btn btn-accent" href="/shareholders/<?= (int) $shareholder['ShareholderID'] ?>/edit">Edit</a>
        <form method="post" action="/shareholders/<?= (int) $shareholder['ShareholderID'] ?>/delete" class="inline-form" onsubmit="return confirm('Delete this shareholder?');">
            <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
            <button type="submit" class="btn btn-ghost btn-danger-outline">Delete</button>
        </form>
    </div>

    <div class="detail-grid">
        <dl class="kv">
            <dt>Share Holder Name</dt>
            <dd><?= View::e((string) $shareholder['ShareholderName']) ?></dd>
            <dt>Number of Shares</dt>
            <dd><?= View::e($shares) ?></dd>
        </dl>
        <dl class="kv">
            <dt>Father / Husband Name</dt>
            <dd><?= View::e($show($shareholder['FatherOrHusbandName'] ?? null)) ?></dd>
            <dt>CNIC / PPN No</dt>
            <dd><?= View::e($show($shareholder['CNICNumber'] ?? null)) ?></dd>
        </dl>
    </div>
</section>
