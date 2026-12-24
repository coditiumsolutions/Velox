<?php
use Velox\View;
/** @var array<string, mixed> $director */
/** @var list<array<string, mixed>> $companies */
/** @var array<string, string> $errors */
/** @var string $mode */
/** @var int $returnCompanyId */
$isCreate = ($mode ?? 'edit') === 'create';
$directorId = (int) ($director['DirectorID'] ?? 0);
$companyId = (int) ($director['CompanyID'] ?? 0);
$returnCompanyId = (int) ($returnCompanyId ?? 0);
$companies = $companies ?? [];
if ($isCreate && $returnCompanyId <= 0) {
    $returnCompanyId = $companyId;
}
$backHref = $isCreate && $returnCompanyId > 0
    ? '/companies/' . $returnCompanyId . '?tab=directors'
    : ($isCreate ? '/directors' : '/directors/' . $directorId);
$backLabel = $isCreate && $returnCompanyId > 0 ? '← Back to company directors' : ($isCreate ? '← Back to directors' : '← Back to director');
?>
<p class="company-form-back"><a href="<?= View::e($backHref) ?>"><?= View::e($backLabel) ?></a></p>

<section class="panel">
    <div class="panel-head">
        <h2><?= $isCreate ? 'Add director' : 'Edit director' ?></h2>
    </div>

    <form class="company-form" method="post" action="<?= $isCreate ? '/directors' : '/directors/' . $directorId ?>">
        <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
        <?php if ($isCreate): ?>
            <input type="hidden" name="CompanyID" value="<?= $companyId > 0 ? $companyId : '' ?>">
            <input type="hidden" name="return_company_id" value="<?= $returnCompanyId ?>">
        <?php endif; ?>

        <?php if (!empty($errors['form'])): ?>
            <div class="alert" style="margin:1rem 1.15rem 0"><?= View::e($errors['form']) ?></div>
        <?php endif; ?>
        <?php if ($isCreate && !empty($errors['CompanyID'])): ?>
            <div class="alert" style="margin:1rem 1.15rem 0"><?= View::e($errors['CompanyID']) ?></div>
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-group form-span-2">
                <label for="DirectorName">Director Name *</label>
                <input id="DirectorName" name="DirectorName" required maxlength="250"
                       value="<?= View::e((string) ($director['DirectorName'] ?? '')) ?>">
                <?php if (!empty($errors['DirectorName'])): ?><div class="field-error"><?= View::e($errors['DirectorName']) ?></div><?php endif; ?>
            </div>

            <?php if (!$isCreate): ?>
            <div class="form-group form-span-2">
                <label for="CompanyID">Company *</label>
                <select id="CompanyID" name="CompanyID" required>
                    <option value="">Select company</option>
                    <?php foreach ($companies as $company): ?>
                        <option value="<?= (int) $company['CompanyID'] ?>" <?= (int) ($director['CompanyID'] ?? 0) === (int) $company['CompanyID'] ? 'selected' : '' ?>>
                            <?= View::e((string) $company['CompanyName']) ?> (<?= View::e((string) $company['RegistrationNo']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['CompanyID'])): ?><div class="field-error"><?= View::e($errors['CompanyID']) ?></div><?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (!$isCreate): ?>
            <div class="form-group">
                <label for="DirectorType">Director Type</label>
                <input id="DirectorType" name="DirectorType" maxlength="100"
                       value="<?= View::e((string) ($director['DirectorType'] ?? '')) ?>">
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="CNICNumber">CNIC / PPN No</label>
                <input id="CNICNumber" name="CNICNumber" maxlength="15"
                       value="<?= View::e((string) ($director['CNICNumber'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="DateOfAppointment">Date of Appointment</label>
                <input id="DateOfAppointment" type="date" name="DateOfAppointment"
                       value="<?= View::e((string) ($director['DateOfAppointment'] ?? '')) ?>">
            </div>
            <?php if (!$isCreate): ?>
            <div class="form-group">
                <label for="DateOfResignation">Date of Resignation</label>
                <input id="DateOfResignation" type="date" name="DateOfResignation"
                       value="<?= View::e((string) ($director['DateOfResignation'] ?? '')) ?>">
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="NoOfShares">Number of Shares</label>
                <input id="NoOfShares" name="NoOfShares"
                       value="<?= View::e((string) ($director['NoOfShares'] ?? '')) ?>">
                <?php if (!empty($errors['NoOfShares'])): ?><div class="field-error"><?= View::e($errors['NoOfShares']) ?></div><?php endif; ?>
            </div>
            <div class="form-group form-span-2">
                <label for="Address">Address</label>
                <input id="Address" name="Address" maxlength="500"
                       value="<?= View::e((string) ($director['Address'] ?? '')) ?>">
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost" href="<?= View::e($backHref) ?>">Cancel</a>
            <button class="btn btn-accent" type="submit"><?= $isCreate ? 'Add director' : 'Save changes' ?></button>
        </div>
    </form>
</section>
