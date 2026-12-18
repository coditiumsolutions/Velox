<?php
use Velox\View;
/** @var array<int, array<string,mixed>> $users */
/** @var array{id:int,name:string,email:string}|null $user */
/** @var array{type:string,message:string}|null $flash */
$currentUserId = (int) ($user['id'] ?? 0);
?>
<?php if (!empty($flash)): ?>
    <div class="flash flash-<?= View::e($flash['type'] === 'error' ? 'error' : $flash['type']) ?>">
        <?= View::e($flash['message']) ?>
    </div>
<?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Users</h2>
            <div class="muted"><?= number_format(count($users)) ?> staff accounts</div>
        </div>
        <a class="btn btn-accent" href="/setup/users/create">New user</a>
    </div>
    <div class="table-wrap">
        <table class="data">
            <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Created</th>
                <th>Updated</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$users): ?>
                <tr><td colspan="5" class="muted">No users found.</td></tr>
            <?php endif; ?>
            <?php foreach ($users as $row): ?>
                <tr>
                    <td><?= View::e((string) $row['name']) ?></td>
                    <td><?= View::e((string) $row['email']) ?></td>
                    <td><?= View::e((string) ($row['created_at'] ?? '—')) ?></td>
                    <td><?= View::e((string) ($row['updated_at'] ?? '—')) ?></td>
                    <td class="actions-cell">
                        <a class="btn-link" href="/setup/users/<?= (int) $row['id'] ?>/edit">Edit</a>
                        <?php if ((int) $row['id'] !== $currentUserId): ?>
                            <form method="post" action="/setup/users/<?= (int) $row['id'] ?>/delete" class="inline-form" onsubmit="return confirm('Delete this user?');">
                                <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
                                <button type="submit" class="btn-link btn-link-danger">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
