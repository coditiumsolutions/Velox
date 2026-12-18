<?php
use Velox\View;
/** @var string $mode */
/** @var array<string,mixed> $formUser */
/** @var array<string,string> $errors */
$isEdit = $mode === 'edit';
$action = $isEdit ? '/setup/users/' . (int) ($formUser['id'] ?? 0) : '/setup/users';
?>
<p style="margin:0 0 1rem"><a href="/setup/users">← Back to users</a></p>

<section class="panel">
    <div class="panel-head">
        <h2><?= $isEdit ? 'Edit user' : 'New user' ?></h2>
    </div>

    <form class="setup-form" method="post" action="<?= View::e($action) ?>">
        <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="name">Name *</label>
                <input id="name" name="name" required maxlength="120" value="<?= View::e((string) ($formUser['name'] ?? '')) ?>">
                <?php if (!empty($errors['name'])): ?><div class="field-error"><?= View::e($errors['name']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="email">Email *</label>
                <input id="email" type="email" name="email" required maxlength="190" value="<?= View::e((string) ($formUser['email'] ?? '')) ?>">
                <?php if (!empty($errors['email'])): ?><div class="field-error"><?= View::e($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="form-group form-span-2">
                <label for="password"><?= $isEdit ? 'New password (optional)' : 'Password *' ?></label>
                <input id="password" type="password" name="password" <?= $isEdit ? '' : 'required' ?> minlength="8" autocomplete="new-password">
                <?php if (!empty($errors['password'])): ?><div class="field-error"><?= View::e($errors['password']) ?></div><?php endif; ?>
                <?php if ($isEdit): ?>
                    <div class="muted">Leave blank to keep the current password.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost" href="/setup/users">Cancel</a>
            <button class="btn btn-accent" type="submit"><?= $isEdit ? 'Save changes' : 'Create user' ?></button>
        </div>
    </form>
</section>
