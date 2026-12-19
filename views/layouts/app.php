<?php
use Velox\View;
/** @var string $content */
/** @var string $title */
/** @var array{id:int,name:string,email:string}|null $user */
$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$sticky = true;
$companyMatch = [];
$companyIdFromUrl = preg_match('#^/companies/(\d+)$#', $current, $companyMatch) ? (int) $companyMatch[1] : 0;
if ($companyIdFromUrl > 0) {
    $_SESSION['last_company_id'] = $companyIdFromUrl;
}
$isSetup = str_starts_with($current, '/setup');
$setupSection = match (true) {
    str_starts_with($current, '/setup/configs') => 'configs',
    str_starts_with($current, '/setup/password') => 'password',
    default => 'users',
};
$active = match (true) {
    $isSetup => 'setup',
    str_starts_with($current, '/excel') => 'excel',
    str_starts_with($current, '/directors') => 'directors',
    str_starts_with($current, '/shareholders') => 'shareholders',
    str_starts_with($current, '/charges') => 'charges',
    str_starts_with($current, '/reports') => 'reports',
    str_starts_with($current, '/companies') => 'companies',
    default => 'dashboard',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($title ?? 'Velox') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-body">
<?php require dirname(__DIR__) . '/partials/topbar.php'; ?>

<div class="app-shell" data-app-shell>
    <div class="sidebar-backdrop" data-sidebar-backdrop hidden></div>

    <aside class="app-sidebar" id="app-sidebar" data-app-sidebar>
        <div class="sidebar-head">
            <span class="sidebar-label">Menu</span>
            <button type="button" class="sidebar-close-btn" data-sidebar-close aria-label="Hide sidebar">×</button>
        </div>
        <nav class="app-nav">
            <?php if ($isSetup): ?>
                <a href="/setup/users" class="<?= $setupSection === 'users' ? 'active' : '' ?>">Users</a>
                <a href="/setup/configs" class="<?= $setupSection === 'configs' ? 'active' : '' ?>">Configs</a>
                <a href="/setup/password" class="<?= $setupSection === 'password' ? 'active' : '' ?>">Change Passwords</a>
            <?php else: ?>
                <a href="/dashboard" class="<?= $active === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
                <a href="/companies" class="<?= $active === 'companies' ? 'active' : '' ?>">Companies</a>
                <a href="/directors" class="<?= $active === 'directors' ? 'active' : '' ?>">Directors</a>
                <a href="/shareholders" class="<?= $active === 'shareholders' ? 'active' : '' ?>">Other ShareHolders</a>
                <a href="/charges" class="<?= $active === 'charges' ? 'active' : '' ?>">Charges</a>
                <a href="/reports" class="<?= $active === 'reports' ? 'active' : '' ?>">Reports</a>
                <a href="/excel" class="<?= $active === 'excel' ? 'active' : '' ?>">Excel</a>
            <?php endif; ?>
        </nav>
        <form method="post" action="/logout" class="sidebar-logout">
            <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
            <button class="btn btn-ghost logout-btn" type="submit">Logout</button>
        </form>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <div class="app-topbar-left">
                <button
                    type="button"
                    class="sidebar-toggle"
                    data-sidebar-toggle
                    aria-expanded="true"
                    aria-controls="app-sidebar"
                    title="Show / hide sidebar"
                >
                    <span class="sidebar-toggle-icon" aria-hidden="true">☰</span>
                    <span data-sidebar-toggle-label>Hide menu</span>
                </button>
            </div>
            <div class="topbar-user">
                <span class="muted"><?= View::e($user['name'] ?? 'Staff') ?></span>
                <form method="post" action="/logout">
                    <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
                    <button class="btn btn-accent" type="submit">Logout</button>
                </form>
            </div>
        </header>
        <main class="app-content">
            <?= $content ?>
        </main>
    </div>
</div>

<?php require dirname(__DIR__) . '/partials/topbar_script.php'; ?>
<script>
(() => {
  const shell = document.querySelector('[data-app-shell]');
  const sidebar = document.querySelector('[data-app-sidebar]');
  const backdrop = document.querySelector('[data-sidebar-backdrop]');
  const toggleBtn = document.querySelector('[data-sidebar-toggle]');
  const closeBtn = document.querySelector('[data-sidebar-close]');
  const label = document.querySelector('[data-sidebar-toggle-label]');
  if (!shell || !sidebar || !toggleBtn) return;

  const STORAGE_KEY = 'velox.sidebarHidden';
  const mq = window.matchMedia('(max-width: 960px)');

  const isMobile = () => mq.matches;

  const setHidden = (hidden) => {
    shell.classList.toggle('sidebar-hidden', hidden);
    sidebar.classList.toggle('is-open', !hidden && isMobile());
    toggleBtn.setAttribute('aria-expanded', String(!hidden));
    if (label) label.textContent = hidden ? 'Show menu' : 'Hide menu';
    if (backdrop) backdrop.hidden = !(isMobile() && !hidden);
    if (!isMobile()) {
      localStorage.setItem(STORAGE_KEY, hidden ? '1' : '0');
    }
  };

  const sync = () => {
    if (isMobile()) {
      setHidden(true);
    } else {
      setHidden(localStorage.getItem(STORAGE_KEY) === '1');
    }
  };

  toggleBtn.addEventListener('click', () => {
    const currentlyHidden = shell.classList.contains('sidebar-hidden');
    setHidden(!currentlyHidden);
  });
  closeBtn?.addEventListener('click', () => setHidden(true));
  backdrop?.addEventListener('click', () => setHidden(true));
  mq.addEventListener('change', sync);
  sync();
})();
</script>
</body>
</html>
