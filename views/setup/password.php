<?php
use Velox\View;
/** @var array<string,string> $errors */
/** @var array{type:string,message:string}|null $flash */
?>
<?php if (!empty($flash)): ?>
    <div class="flash flash-<?= View::e($flash['type']) ?>"><?= View::e($flash['message']) ?></div>
<?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Change password</h2>
            <div class="muted">Update your staff account password</div>
        </div>
    </div>
    <form method="post" action="/setup/password" class="setup-form">
        <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
        <div class="form-grid">
            <div class="form-group form-span-2">
                <label for="current_password">Current password</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
                <?php if (!empty($errors['current_password'])): ?>
                    <div class="muted"><?= View::e($errors['current_password']) ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="new_password">New password</label>
                <input id="new_password" type="password" name="new_password" required minlength="8" autocomplete="new-password">
                <?php if (!empty($errors['new_password'])): ?>
                    <div class="muted"><?= View::e($errors['new_password']) ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm new password</label>
                <input id="confirm_password" type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
                <?php if (!empty($errors['confirm_password'])): ?>
                    <div class="muted"><?= View::e($errors['confirm_password']) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-accent" type="submit">Update password</button>
        </div>
    </form>
</section>
