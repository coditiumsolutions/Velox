<?php
use Velox\View;
/** @var array<string, mixed> $charge */
/** @var list<array<string, mixed>> $companies */
/** @var array<string, string> $errors */
/** @var string $mode */
/** @var int $returnCompanyId */
$isCreate = ($mode ?? 'edit') === 'create';
$chargeId = (int) ($charge['ChargeID'] ?? 0);
$returnCompanyId = (int) ($returnCompanyId ?? 0);
$backHref = $isCreate && $returnCompanyId > 0
    ? '/companies/' . $returnCompanyId . '?tab=charges'
    : ($isCreate ? '/charges' : '/charges/' . $chargeId);
$backLabel = $isCreate && $returnCompanyId > 0 ? '← Back to company charges' : ($isCreate ? '← Back to charges' : '← Back to charge');
?>
<p class="company-form-back"><a href="<?= View::e($backHref) ?>"><?= View::e($backLabel) ?></a></p>

<section class="panel">
    <div class="panel-head">
        <h2><?= $isCreate ? 'Add charge' : 'Edit charge' ?></h2>
    </div>

    <form class="company-form charge-form" method="post" action="<?= $isCreate ? '/charges' : '/charges/' . $chargeId ?>">
        <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
        <?php if ($isCreate): ?>
            <input type="hidden" name="return_company_id" value="<?= $returnCompanyId ?>">
        <?php endif; ?>

        <?php if (!empty($errors['form'])): ?>
            <div class="alert" style="margin:1rem 1.15rem 0"><?= View::e($errors['form']) ?></div>
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-group form-span-2">
                <label for="CompanyID">Company *</label>
                <select id="CompanyID" name="CompanyID" required>
                    <option value="">Select company</option>
                    <?php foreach ($companies as $company): ?>
                        <option value="<?= (int) $company['CompanyID'] ?>" <?= (int) ($charge['CompanyID'] ?? 0) === (int) $company['CompanyID'] ? 'selected' : '' ?>>
                            <?= View::e((string) $company['CompanyName']) ?> (<?= View::e((string) $company['RegistrationNo']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['CompanyID'])): ?><div class="field-error"><?= View::e($errors['CompanyID']) ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="SrNo">Sr No</label>
                <input id="SrNo" name="SrNo" value="<?= View::e((string) ($charge['SrNo'] ?? '')) ?>">
                <?php if (!empty($errors['SrNo'])): ?><div class="field-error"><?= View::e($errors['SrNo']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="Form">Form</label>
                <input id="Form" name="Form" maxlength="100" value="<?= View::e((string) ($charge['Form'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="RankingOfCharge">Ranking of charge</label>
                <input id="RankingOfCharge" name="RankingOfCharge" maxlength="100" value="<?= View::e((string) ($charge['RankingOfCharge'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="BankType">Bank type</label>
                <select id="BankType" name="BankType">
                    <option value="">Select</option>
                    <option value="Single" <?= (($charge['BankType'] ?? '') === 'Single') ? 'selected' : '' ?>>Single</option>
                    <option value="Multiple" <?= (($charge['BankType'] ?? '') === 'Multiple') ? 'selected' : '' ?>>Multiple</option>
                </select>
                <?php if (!empty($errors['BankType'])): ?><div class="field-error"><?= View::e($errors['BankType']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="DateOfInstrument">Date of instrument</label>
                <input id="DateOfInstrument" type="date" name="DateOfInstrument" value="<?= View::e((string) ($charge['DateOfInstrument'] ?? '')) ?>">
                <?php if (!empty($errors['DateOfInstrument'])): ?><div class="field-error"><?= View::e($errors['DateOfInstrument']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="DateOfCertificate">Date of certificate</label>
                <input id="DateOfCertificate" type="date" name="DateOfCertificate" value="<?= View::e((string) ($charge['DateOfCertificate'] ?? '')) ?>">
                <?php if (!empty($errors['DateOfCertificate'])): ?><div class="field-error"><?= View::e($errors['DateOfCertificate']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="Amount">Amount</label>
                <input id="Amount" name="Amount" value="<?= View::e((string) ($charge['Amount'] ?? '')) ?>">
                <?php if (!empty($errors['Amount'])): ?><div class="field-error"><?= View::e($errors['Amount']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="DateSatisfied">Date satisfied</label>
                <input id="DateSatisfied" type="date" name="DateSatisfied" value="<?= View::e((string) ($charge['DateSatisfied'] ?? '')) ?>">
                <?php if (!empty($errors['DateSatisfied'])): ?><div class="field-error"><?= View::e($errors['DateSatisfied']) ?></div><?php endif; ?>
            </div>
            <div class="form-group form-span-2">
                <label for="DescriptionOfInstrument">Description of instrument</label>
                <input id="DescriptionOfInstrument" name="DescriptionOfInstrument" maxlength="500" value="<?= View::e((string) ($charge['DescriptionOfInstrument'] ?? '')) ?>">
            </div>
            <div class="form-group form-span-2">
                <label for="PropertyLocation">Property location</label>
                <input id="PropertyLocation" name="PropertyLocation" maxlength="500" value="<?= View::e((string) ($charge['PropertyLocation'] ?? '')) ?>">
            </div>
            <div class="form-group form-span-2 form-group-top">
                <label for="DescriptionOfSecurities">Description of securities</label>
                <textarea id="DescriptionOfSecurities" name="DescriptionOfSecurities" rows="3"><?= View::e((string) ($charge['DescriptionOfSecurities'] ?? '')) ?></textarea>
            </div>
            <div class="form-group form-span-2 form-group-top">
                <label for="ParticularsOfProperty">Particulars of property</label>
                <textarea id="ParticularsOfProperty" name="ParticularsOfProperty" rows="3"><?= View::e((string) ($charge['ParticularsOfProperty'] ?? '')) ?></textarea>
            </div>
            <div class="form-group form-span-2 form-group-top">
                <label for="Remarks">Remarks</label>
                <textarea id="Remarks" name="Remarks" rows="3"><?= View::e((string) ($charge['Remarks'] ?? '')) ?></textarea>
            </div>
            <div class="form-group form-span-2 form-group-top">
                <label for="RemarksForm17">Remarks Form 17</label>
                <textarea id="RemarksForm17" name="RemarksForm17" rows="3"><?= View::e((string) ($charge['RemarksForm17'] ?? '')) ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost" href="<?= View::e($backHref) ?>">Cancel</a>
            <button class="btn btn-accent" type="submit"><?= $isCreate ? 'Add charge' : 'Save changes' ?></button>
        </div>
    </form>
</section>
