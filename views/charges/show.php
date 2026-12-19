<?php
use Velox\View;
/** @var array<string,mixed> $charge */
/** @var array{type:string,message:string}|null $flash */

$money = static function ($value): string {
    if ($value === null || $value === '') {
        return '—';
    }
    return number_format((float) $value, 2);
};

$show = static function ($value): string {
    $text = trim((string) ($value ?? ''));
    return $text === '' ? '—' : $text;
};
?>
<?php if (!empty($flash)): ?>
    <div class="flash flash-<?= View::e($flash['type']) ?>"><?= View::e($flash['message']) ?></div>
<?php endif; ?>

<section class="panel company-record-panel charge-record-panel">
    <div class="panel-head">
        <div>
            <h2>Charge <?= (int) $charge['SrNo'] ?></h2>
            <div class="muted">
                <a class="link-view" href="/companies/<?= (int) $charge['CompanyID'] ?>?tab=charges">
                    <?= View::e((string) $charge['CompanyName']) ?>
                </a>
                · Reg. No <?= View::e((string) $charge['RegistrationNo']) ?>
            </div>
        </div>
        <a class="btn btn-ghost" href="/companies/<?= (int) $charge['CompanyID'] ?>?tab=charges">← Back</a>
    </div>

    <div class="record-actions">
        <a class="btn btn-accent" href="/charges/<?= (int) $charge['ChargeID'] ?>/edit">Edit</a>
        <form method="post" action="/charges/<?= (int) $charge['ChargeID'] ?>/delete" class="inline-form" onsubmit="return confirm('Delete this charge?');">
            <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
            <button type="submit" class="btn btn-ghost btn-danger-outline">Delete</button>
        </form>
    </div>

    <div class="detail-grid">
        <dl class="kv">
            <dt>Company</dt>
            <dd><?= View::e((string) $charge['CompanyName']) ?></dd>
            <dt>Sr No</dt>
            <dd><?= (int) $charge['SrNo'] ?></dd>
            <dt>Form</dt>
            <dd><?= View::e($show($charge['Form'] ?? null)) ?></dd>
            <dt>Ranking of charge</dt>
            <dd><?= View::e($show($charge['RankingOfCharge'] ?? null)) ?></dd>
            <dt>Bank type</dt>
            <dd><?= View::e($show($charge['BankType'] ?? null)) ?></dd>
            <dt>Amount</dt>
            <dd><?= View::e($money($charge['Amount'] ?? null)) ?></dd>
            <dt>Date of instrument</dt>
            <dd><?= View::e($show($charge['DateOfInstrument'] ?? null)) ?></dd>
            <dt>Date of certificate</dt>
            <dd><?= View::e($show($charge['DateOfCertificate'] ?? null)) ?></dd>
            <dt>Date satisfied</dt>
            <dd><?= View::e($show($charge['DateSatisfied'] ?? null)) ?></dd>
        </dl>
        <dl class="kv">
            <dt>Description of instrument</dt>
            <dd><?= View::e($show($charge['DescriptionOfInstrument'] ?? null)) ?></dd>
            <dt>Property location</dt>
            <dd><?= View::e($show($charge['PropertyLocation'] ?? null)) ?></dd>
            <dt>Description of securities</dt>
            <dd><?= View::e($show($charge['DescriptionOfSecurities'] ?? null)) ?></dd>
            <dt>Particulars of property</dt>
            <dd><?= View::e($show($charge['ParticularsOfProperty'] ?? null)) ?></dd>
            <dt>Remarks</dt>
            <dd><?= View::e($show($charge['Remarks'] ?? null)) ?></dd>
            <dt>Remarks Form 17</dt>
            <dd><?= View::e($show($charge['RemarksForm17'] ?? null)) ?></dd>
        </dl>
    </div>
</section>
