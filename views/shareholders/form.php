<?php
use Velox\View;
/** @var array<string, mixed> $shareholder */
/** @var array<string, string> $errors */
/** @var string $mode */
/** @var int $returnCompanyId */
$isCreate = ($mode ?? 'edit') === 'create';
$shareholderId = (int) ($shareholder['ShareholderID'] ?? 0);
$companyId = (int) ($shareholder['CompanyID'] ?? 0);
$returnCompanyId = (int) ($returnCompanyId ?? 0);
if ($returnCompanyId <= 0) {
    $returnCompanyId = $companyId;
}
$backHref = $returnCompanyId > 0
    ? '/companies/' . $returnCompanyId . '?tab=shareholders'
    : ($isCreate ? '/shareholders' : '/shareholders/' . $shareholderId);
$backLabel = $returnCompanyId > 0 ? '← Back to company shareholders' : ($isCreate ? '← Back to shareholders' : '← Back to shareholder');
$sharesValue = (string) ($shareholder['NoOfShares'] ?? $shareholder['NumberShares'] ?? '');
?>
<p class="company-form-back"><a href="<?= View::e($backHref) ?>"><?= View::e($backLabel) ?></a></p>

<section class="panel">
    <div class="panel-head">
        <h2><?= $isCreate ? 'Add Share Holder' : 'Edit Share Holder' ?></h2>
    </div>

    <form class="company-form shareholder-form" method="post" action="<?= $isCreate ? '/shareholders' : '/shareholders/' . $shareholderId ?>">
        <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
        <input type="hidden" name="CompanyID" value="<?= $companyId > 0 ? $companyId : '' ?>">
        <?php if ($isCreate): ?>
            <input type="hidden" name="return_company_id" value="<?= $returnCompanyId ?>">
        <?php endif; ?>

        <?php if (!empty($errors['form'])): ?>
            <div class="alert" style="margin:1rem 1.15rem 0"><?= View::e($errors['form']) ?></div>
        <?php endif; ?>
        <?php if (!empty($errors['CompanyID'])): ?>
            <div class="alert" style="margin:1rem 1.15rem 0"><?= View::e($errors['CompanyID']) ?></div>
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-group form-span-2">
                <label for="ShareholderName">Share Holder Name *</label>
                <input id="ShareholderName" name="ShareholderName" required maxlength="250"
                       value="<?= View::e((string) ($shareholder['ShareholderName'] ?? '')) ?>">
                <?php if (!empty($errors['ShareholderName'])): ?><div class="field-error"><?= View::e($errors['ShareholderName']) ?></div><?php endif; ?>
            </div>
            <div class="form-group form-span-2">
                <label for="NumberShares">Number of Shares *</label>
                <input id="NumberShares" name="NumberShares" required
                       value="<?= View::e($sharesValue) ?>" placeholder="1000000">
                <?php if (!empty($errors['NoOfShares'])): ?><div class="field-error"><?= View::e($errors['NoOfShares']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="shareholder-optional">
            <h3>Optional detail</h3>
            <div class="form-grid">
                <div class="form-group form-span-2">
                    <label for="FatherOrHusbandName">Father / Husband Name</label>
                    <input id="FatherOrHusbandName" name="FatherOrHusbandName" maxlength="250"
                           value="<?= View::e((string) ($shareholder['FatherOrHusbandName'] ?? '')) ?>">
                </div>
                <div class="form-group form-span-2">
                    <label for="CNICNumber">CNIC / PPN No</label>
                    <input id="CNICNumber" name="CNICNumber" maxlength="15"
                           value="<?= View::e((string) ($shareholder['CNICNumber'] ?? '')) ?>">
                </div>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost" href="<?= View::e($backHref) ?>">Cancel</a>
            <button class="btn btn-accent" type="submit"><?= $isCreate ? 'Add Share Holder' : 'Save changes' ?></button>
        </div>
    </form>
</section>
