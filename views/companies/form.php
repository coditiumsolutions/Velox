<?php
use Velox\View;
/** @var string $mode */
/** @var array<string, mixed> $company */
/** @var array<string, string> $errors */
$isEdit = $mode === 'edit';
$action = $isEdit ? '/companies/' . (int) ($company['CompanyID'] ?? 0) : '/companies';
?>
<p style="margin:0 0 1rem"><a href="/companies">← Back to companies</a></p>

<section class="panel">
    <div class="panel-head">
        <h2><?= $isEdit ? 'Edit company' : 'New company' ?></h2>
    </div>

    <form class="company-form" method="post" action="<?= View::e($action) ?>">
        <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">

        <?php if (!empty($errors['form'])): ?>
            <div class="alert" style="margin:1rem 1.15rem 0"><?= View::e($errors['form']) ?></div>
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-group">
                <label for="RegistrationNo">Registration No *</label>
                <input id="RegistrationNo" name="RegistrationNo" required maxlength="30"
                       value="<?= View::e((string) ($company['RegistrationNo'] ?? '')) ?>">
                <?php if (!empty($errors['RegistrationNo'])): ?><div class="field-error"><?= View::e($errors['RegistrationNo']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="CompanyName">Company Name *</label>
                <input id="CompanyName" name="CompanyName" required maxlength="250"
                       value="<?= View::e((string) ($company['CompanyName'] ?? '')) ?>">
                <?php if (!empty($errors['CompanyName'])): ?><div class="field-error"><?= View::e($errors['CompanyName']) ?></div><?php endif; ?>
            </div>
            <div class="form-group form-span-2">
                <label for="RegisteredAddress">Registered Address *</label>
                <input id="RegisteredAddress" name="RegisteredAddress" required maxlength="500"
                       value="<?= View::e((string) ($company['RegisteredAddress'] ?? '')) ?>">
                <?php if (!empty($errors['RegisteredAddress'])): ?><div class="field-error"><?= View::e($errors['RegisteredAddress']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="DateOfIncorporation">Date of Incorporation</label>
                <input id="DateOfIncorporation" type="date" name="DateOfIncorporation"
                       value="<?= View::e((string) ($company['DateOfIncorporation'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="NatureOfBusiness">Nature of Business</label>
                <input id="NatureOfBusiness" name="NatureOfBusiness" maxlength="250"
                       value="<?= View::e((string) ($company['NatureOfBusiness'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="TotalShares">Total Shares</label>
                <input id="TotalShares" name="TotalShares" value="<?= View::e((string) ($company['TotalShares'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="SharesIssued">Shares Issued</label>
                <input id="SharesIssued" name="SharesIssued" value="<?= View::e((string) ($company['SharesIssued'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="ParValue">Par Value</label>
                <input id="ParValue" name="ParValue" value="<?= View::e((string) ($company['ParValue'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="AuthorizedCapital">Authorized Capital</label>
                <input id="AuthorizedCapital" name="AuthorizedCapital" value="<?= View::e((string) ($company['AuthorizedCapital'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="PaidUpCapital">Paid-up Capital</label>
                <input id="PaidUpCapital" name="PaidUpCapital" value="<?= View::e((string) ($company['PaidUpCapital'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="CEO">CEO</label>
                <input id="CEO" name="CEO" maxlength="250" value="<?= View::e((string) ($company['CEO'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="CompanySecretary">Company Secretary</label>
                <input id="CompanySecretary" name="CompanySecretary" maxlength="250" value="<?= View::e((string) ($company['CompanySecretary'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="AuditorName">Auditor Name</label>
                <input id="AuditorName" name="AuditorName" maxlength="250" value="<?= View::e((string) ($company['AuditorName'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="LegalAdvisor">Legal Advisor</label>
                <input id="LegalAdvisor" name="LegalAdvisor" maxlength="250" value="<?= View::e((string) ($company['LegalAdvisor'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="LatestFormADate">Latest Form A Date</label>
                <input id="LatestFormADate" type="date" name="LatestFormADate" value="<?= View::e((string) ($company['LatestFormADate'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="LatestForm29Date">Latest Form 29 Date</label>
                <input id="LatestForm29Date" type="date" name="LatestForm29Date" value="<?= View::e((string) ($company['LatestForm29Date'] ?? '')) ?>">
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost" href="/companies">Cancel</a>
            <button class="btn btn-accent" type="submit"><?= $isEdit ? 'Save changes' : 'Create company' ?></button>
        </div>
    </form>
</section>
