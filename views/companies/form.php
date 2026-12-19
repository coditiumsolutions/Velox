<?php
use Velox\View;
/** @var string $mode */
/** @var array<string, mixed> $company */
/** @var array<string, string> $errors */
$isEdit = $mode === 'edit';
$action = $isEdit ? '/companies/' . (int) ($company['CompanyID'] ?? 0) : '/companies';
$provinces = [
    'Islamabad Capital Territory',
    'Punjab',
    'Sindh',
    'Khyber Pakhtunkhwa',
    'Balochistan',
    'Gilgit-Baltistan',
    'Azad Jammu and Kashmir',
];
$currentProvince = trim((string) ($company['Province'] ?? ''));
if ($currentProvince !== '' && !in_array($currentProvince, $provinces, true)) {
    $provinces[] = $currentProvince;
}

$field = static function (
    string $name,
    string $label,
    array $company,
    array $errors,
    array $options = []
): void {
    $type = $options['type'] ?? 'text';
    $required = !empty($options['required']);
    $maxlength = $options['maxlength'] ?? null;
    $span = !empty($options['span']);
    $value = (string) ($company[$name] ?? '');
    ?>
    <div class="form-group<?= $span ? ' form-span-2' : '' ?>">
        <label for="<?= View::e($name) ?>"><?= View::e($label) ?><?= $required ? ' *' : '' ?></label>
        <input id="<?= View::e($name) ?>" name="<?= View::e($name) ?>" type="<?= View::e($type) ?>"
               <?= $required ? 'required' : '' ?>
               <?= $maxlength !== null ? 'maxlength="' . (int) $maxlength . '"' : '' ?>
               value="<?= View::e($value) ?>">
        <?php if (!empty($errors[$name])): ?><div class="field-error"><?= View::e($errors[$name]) ?></div><?php endif; ?>
    </div>
    <?php
};
?>
<p class="company-form-back"><a href="/companies">← Back to companies</a></p>

<section class="panel">
    <?php if ($isEdit): ?>
        <div class="panel-head">
            <h2>Edit company</h2>
        </div>
    <?php endif; ?>

    <form class="company-form company-record-form" method="post" action="<?= View::e($action) ?>">
        <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">

        <?php if (!empty($errors['form'])): ?>
            <div class="alert" style="margin:1rem 1.15rem 0"><?= View::e($errors['form']) ?></div>
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-row">
                <?php $field('CompanyName', 'Name of Company', $company, $errors, ['required' => true, 'maxlength' => 250]); ?>
                <?php $field('RegisteredAddress', 'Registered Office', $company, $errors, ['required' => true, 'maxlength' => 500]); ?>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="Province">Province</label>
                    <select id="Province" name="Province">
                        <option value="">Select province</option>
                        <?php foreach ($provinces as $province): ?>
                            <option value="<?= View::e($province) ?>" <?= $currentProvince === $province ? 'selected' : '' ?>>
                                <?= View::e($province) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['Province'])): ?><div class="field-error"><?= View::e($errors['Province']) ?></div><?php endif; ?>
                </div>
                <?php $field('DateOfIncorporation', 'Date of Incorporation', $company, $errors, ['type' => 'date']); ?>
            </div>
            <div class="form-row">
                <?php $field('RegistrationNo', 'Registration No', $company, $errors, ['required' => true, 'maxlength' => 30]); ?>
                <?php $field('NatureOfBusiness', 'Line of Business', $company, $errors, ['maxlength' => 250]); ?>
            </div>
            <div class="form-row">
                <?php $field('LatestFormADate', 'Date of Last Form A', $company, $errors, ['type' => 'date']); ?>
                <?php $field('LatestForm29Date', 'Date of Last Form 29/9', $company, $errors, ['type' => 'date']); ?>
            </div>
            <div class="form-row">
                <?php $field('AuthorizedCapital', 'Authorized Capital', $company, $errors); ?>
                <?php $field('TotalShares', 'Divided Into', $company, $errors); ?>
            </div>
            <div class="form-row">
                <?php $field('ParValue', 'Share', $company, $errors); ?>
                <?php $field('PaidUpCapital', 'Paid-up Capital', $company, $errors); ?>
            </div>
            <div class="form-row">
                <?php $field('SharesIssued', 'Divided Into Paid-up', $company, $errors); ?>
                <?php $field('SharePaidUp', 'Share Paid-up', $company, $errors); ?>
            </div>
            <div class="form-row">
                <?php $field('CEO', 'Chief Executive', $company, $errors, ['maxlength' => 250]); ?>
                <?php $field('CompanySecretary', 'Company Secretary', $company, $errors, ['maxlength' => 250]); ?>
            </div>
            <div class="form-row">
                <?php $field('AuditorName', 'Auditor Name', $company, $errors, ['maxlength' => 250]); ?>
                <?php $field('LegalAdvisor', 'Legal Advisor', $company, $errors, ['maxlength' => 250]); ?>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost" href="/companies">Cancel</a>
            <button class="btn btn-accent" type="submit"><?= $isEdit ? 'Save changes' : 'Create company' ?></button>
        </div>
    </form>
</section>
