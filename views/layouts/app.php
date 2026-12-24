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
    <link rel="stylesheet" href="/assets/css/app.css?v=202612241612">
</head>
<body class="app-body">
<?php require dirname(__DIR__) . '/partials/topbar.php'; ?>

<div class="app-shell" data-app-shell>
    <div class="sidebar-backdrop" data-sidebar-backdrop hidden></div>

    <aside class="app-sidebar" id="app-sidebar" data-app-sidebar>
        <button type="button" class="sidebar-close-btn" data-sidebar-close aria-label="Hide sidebar">×</button>
        <div class="sidebar-brand" role="img" aria-label="FBR Pakistan"></div>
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
                <?php if ($companyIdFromUrl > 0 && !empty($company)): ?>
                    <div class="topbar-company-title">
                        <strong><?= View::e((string) $company['CompanyName']) ?></strong>
                        <span>Reg. No <?= View::e((string) $company['RegistrationNo']) ?></span>
                    </div>
                    <div class="topbar-actions-menu" data-company-actions-menu>
                        <button type="button" class="btn topbar-actions-toggle" data-company-actions-toggle aria-expanded="false" aria-haspopup="true">
                            Actions
                            <span class="menu-twistie" aria-hidden="true"></span>
                        </button>
                        <div class="topbar-actions-dropdown" data-company-actions-dropdown hidden>
                            <a href="/reports/<?= $companyIdFromUrl ?>/pdf/file" target="_blank" rel="noopener">Open PDF</a>
                            <a href="/reports/<?= $companyIdFromUrl ?>/pdf/file?download=1">Download</a>
                            <a href="/reports/<?= $companyIdFromUrl ?>" target="_blank" rel="noopener">HTML report</a>
                            <a href="/companies/<?= $companyIdFromUrl ?>/edit">Edit</a>
                            <form method="post" action="/companies/<?= $companyIdFromUrl ?>/delete" onsubmit="return confirm('Delete this company and related records?');">
                                <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
                                <button type="submit">Delete</button>
                            </form>
                            <a href="/companies">← Back</a>
                        </div>
                    </div>
                    <div class="company-reports-menu" data-company-reports-menu>
                        <button type="button" class="btn btn-report" data-company-reports-toggle aria-expanded="false" aria-haspopup="true">
                            Reports
                            <span class="menu-twistie" aria-hidden="true"></span>
                        </button>
                        <div class="company-reports-dropdown" data-company-reports-dropdown hidden>
                            <a class="btn btn-report" href="/reports/<?= $companyIdFromUrl ?>/pdf/file" target="_blank" rel="noopener">Covering Report</a>
                            <a class="btn btn-report" href="/reports/<?= $companyIdFromUrl ?>/date-wise/file" target="_blank" rel="noopener">Date Wise Report</a>
                            <a class="btn btn-report" href="/reports/<?= $companyIdFromUrl ?>/bank-wise/file" target="_blank" rel="noopener">Bank Wise Report</a>
                            <button type="button" class="btn btn-report">Security Wise Report</button>
                            <button type="button" class="btn btn-report">Joint Charges</button>
                        </div>
                    </div>
                <?php endif; ?>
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
<script>
(() => {
  const menu = document.querySelector('[data-company-actions-menu]');
  const toggle = document.querySelector('[data-company-actions-toggle]');
  const dropdown = document.querySelector('[data-company-actions-dropdown]');
  if (!menu || !toggle || !dropdown) return;

  const setOpen = (open) => {
    menu.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    dropdown.hidden = !open;
  };

  toggle.addEventListener('click', (event) => {
    event.stopPropagation();
    const reportsMenu = document.querySelector('[data-company-reports-menu]');
    const reportsToggle = document.querySelector('[data-company-reports-toggle]');
    const reportsDropdown = document.querySelector('[data-company-reports-dropdown]');
    if (reportsMenu && reportsToggle && reportsDropdown) {
      reportsMenu.classList.remove('is-open');
      reportsToggle.setAttribute('aria-expanded', 'false');
      reportsDropdown.hidden = true;
    }
    setOpen(dropdown.hidden);
  });
  dropdown.addEventListener('click', (event) => event.stopPropagation());
  document.addEventListener('click', () => setOpen(false));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setOpen(false);
  });
})();
</script>
<script>
(() => {
  const menu = document.querySelector('[data-company-reports-menu]');
  const toggle = document.querySelector('[data-company-reports-toggle]');
  const dropdown = document.querySelector('[data-company-reports-dropdown]');
  if (!menu || !toggle || !dropdown) return;

  const setOpen = (open) => {
    menu.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    dropdown.hidden = !open;
  };

  toggle.addEventListener('click', (event) => {
    event.stopPropagation();
    const actionsMenu = document.querySelector('[data-company-actions-menu]');
    const actionsToggle = document.querySelector('[data-company-actions-toggle]');
    const actionsDropdown = document.querySelector('[data-company-actions-dropdown]');
    if (actionsMenu && actionsToggle && actionsDropdown) {
      actionsMenu.classList.remove('is-open');
      actionsToggle.setAttribute('aria-expanded', 'false');
      actionsDropdown.hidden = true;
    }
    setOpen(dropdown.hidden);
  });
  dropdown.addEventListener('click', (event) => event.stopPropagation());
  document.addEventListener('click', () => setOpen(false));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setOpen(false);
  });
})();
</script>
</body>
</html>
