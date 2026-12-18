<?php
use Velox\View;
/** @var string $active */
/** @var bool $sticky */
/** @var array{id:int,name:string,email:string}|null $user */
$active = $active ?? '';
$sticky = !empty($sticky);
$loggedIn = !empty($user);
?>
<div class="topbar topbar-full<?= $sticky ? ' topbar-sticky' : '' ?>">
    <div class="topbar-inner">
        <a class="topbar-brand" href="<?= $loggedIn ? '/dashboard' : '/' ?>">Velox</a>
        <nav class="topbar-nav topbar-nav-left" aria-label="Primary">
            <?php if ($loggedIn): ?>
                <a class="<?= $active === 'dashboard' ? 'is-active' : '' ?>" href="/dashboard">Dashboard</a>
            <?php endif; ?>
            <a class="<?= $active === 'home' ? 'is-active' : '' ?>" href="/">Home</a>
            <a class="<?= $active === 'companies' ? 'is-active' : '' ?>" href="<?= $loggedIn ? '/companies' : '/login' ?>">Company Info</a>
        </nav>
        <nav class="topbar-nav topbar-nav-right" aria-label="Secondary">
            <a class="<?= $active === 'services' ? 'is-active' : '' ?>" href="/#services">Services</a>
            <?php if ($loggedIn): ?>
                <a href="/logout">Logout</a>
            <?php else: ?>
                <a class="<?= $active === 'login' ? 'is-active' : '' ?>" href="/login">Staff Login</a>
            <?php endif; ?>
        </nav>
        <button class="topbar-menu-btn" type="button" aria-label="Open menu" data-mobile-toggle>☰</button>
    </div>
</div>

<div class="mobile-drawer" data-mobile-drawer hidden>
    <button type="button" class="mobile-drawer-close" data-mobile-close aria-label="Close menu">×</button>
    <?php if ($loggedIn): ?>
        <a href="/dashboard">Dashboard</a>
    <?php endif; ?>
    <a href="/">Home</a>
    <a href="<?= $loggedIn ? '/companies' : '/login' ?>">Company Info</a>
    <a href="/#services" data-mobile-close>Services</a>
    <?php if ($loggedIn): ?>
        <a href="/logout">Logout</a>
    <?php else: ?>
        <a href="/login">Staff Login</a>
    <?php endif; ?>
</div>
