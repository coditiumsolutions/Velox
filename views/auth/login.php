<?php
use Velox\View;
/** @var string|null $error */
/** @var string $email */
/** @var string $password */
/** @var bool $devPrefill */
$active = 'login';
$sticky = true;
require dirname(__DIR__) . '/partials/topbar.php';
?>
<main class="page-shell">
    <section class="section login-section">
        <div class="container login-layout">
            <div class="login-intro">
                <h2>Staff login</h2>
                <p class="lede">Sign in to manage companies, directors, and charges from the Velox portal.</p>
            </div>

            <div class="auth-panel login-panel">
                <?php if (!empty($devPrefill)): ?>
                    <p class="sub dev-note">Dev mode: credentials prefilled.</p>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert"><?= View::e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="/login" autocomplete="on">
                    <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" required value="<?= View::e($email) ?>" placeholder="you@firm.com">
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input id="password" type="password" name="password" required value="<?= View::e($password ?? '') ?>" placeholder="••••••••">
                    </div>
                    <button class="btn btn-accent" type="submit" style="width:100%">Sign in</button>
                </form>
            </div>
        </div>
    </section>
</main>

<footer class="site-footer">
    <div class="container">
        © <?= date('Y') ?> Velox. Audit & company secretarial practice.
    </div>
</footer>

<?php require dirname(__DIR__) . '/partials/topbar_script.php'; ?>
