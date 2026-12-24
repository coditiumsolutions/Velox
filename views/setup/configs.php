<?php
use Velox\View;
/** @var array{app_name:string,support_email:string,timezone:string} $settings */
/** @var list<array{ConfigID:int|string,ConfigKey:string,ConfigValue:string,SortOrder:int|string}> $contents */
/** @var array<string,string> $errors */
/** @var array{type:string,message:string}|null $flash */
$contents = $contents ?? [];
?>
<?php if (!empty($flash)): ?>
    <div class="flash flash-<?= View::e($flash['type']) ?>"><?= View::e($flash['message']) ?></div>
<?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Configs</h2>
            <div class="muted">Application setup settings</div>
        </div>
    </div>
    <form method="post" action="/setup/configs" class="setup-form">
        <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="app_name">Application name</label>
                <input id="app_name" type="text" name="app_name" required value="<?= View::e($settings['app_name']) ?>">
                <?php if (!empty($errors['app_name'])): ?>
                    <div class="muted"><?= View::e($errors['app_name']) ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="support_email">Support email</label>
                <input id="support_email" type="email" name="support_email" value="<?= View::e($settings['support_email']) ?>" placeholder="support@example.com">
                <?php if (!empty($errors['support_email'])): ?>
                    <div class="muted"><?= View::e($errors['support_email']) ?></div>
                <?php endif; ?>
            </div>
            <div class="form-group form-span-2">
                <label for="timezone">Timezone</label>
                <input id="timezone" type="text" name="timezone" required value="<?= View::e($settings['timezone']) ?>" placeholder="UTC">
                <?php if (!empty($errors['timezone'])): ?>
                    <div class="muted"><?= View::e($errors['timezone']) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-accent" type="submit">Save configs</button>
        </div>
    </form>
</section>

<section class="panel" style="margin-top:1rem">
    <div class="panel-head">
        <div>
            <h2>Contents</h2>
            <div class="muted">Key: contents. These values appear as checkboxes on Content Report.</div>
        </div>
    </div>
    <form method="post" action="/setup/configs/contents" class="setup-form">
        <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
        <div class="form-grid">
            <div class="form-group form-span-2">
                <label for="config_value">Config value</label>
                <input id="config_value" type="text" name="config_value" maxlength="250" required placeholder="Summary of Charges Bank Wise">
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-accent" type="submit">Add content</button>
        </div>
    </form>
    <div class="table-wrap">
        <table class="data">
            <thead>
            <tr>
                <th>Config key</th>
                <th>Config value</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$contents): ?>
                <tr><td colspan="3" class="muted">No contents configured.</td></tr>
            <?php endif; ?>
            <?php foreach ($contents as $row): ?>
                <tr>
                    <td><?= View::e((string) $row['ConfigKey']) ?></td>
                    <td><?= View::e((string) $row['ConfigValue']) ?></td>
                    <td class="actions-cell">
                        <form method="post" action="/setup/configs/contents/<?= (int) $row['ConfigID'] ?>/delete" class="inline-form" onsubmit="return confirm('Delete this content?');">
                            <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
                            <button type="submit" class="btn-link btn-link-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
