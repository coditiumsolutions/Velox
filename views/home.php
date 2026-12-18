<?php
use Velox\View;
/** @var array{name:string} $app */
$active = 'home';
$sticky = false;
require __DIR__ . '/partials/topbar.php';
?>
<header class="hero hero-video" aria-label="Velox home banner">
    <video
        class="hero-media"
        src="/assets/video/moving01.mp4"
        autoplay
        muted
        loop
        playsinline
    ></video>
    <div class="hero-wash" aria-hidden="true"></div>

    <div class="hero-copy hero-copy-video">
        <p class="hero-kicker">Velox</p>
        <p class="hero-kicker-sub">Audit &amp; Secretarial</p>
        <div class="hero-rotator" data-hero-rotator>
            <h1 class="hero-rotate-title" data-hero-title>Compliance clarity for Pakistan businesses</h1>
            <p class="hero-rotate-sub" data-hero-sub>From incorporation lifecycle support to securities tracking, Velox keeps statutory work moving.</p>
        </div>
    </div>
</header>

<section class="section" id="services">
    <div class="container">
        <h2>Firm practice</h2>
        <p class="lede">Velox supports boards, CFOs, and company secretaries with clean records, filing discipline, and charge monitoring.</p>
        <ul class="service-list">
            <li>
                <h3>Statutory audit</h3>
                <p>Independent assurance on financial statements with practical recommendations for control and disclosure.</p>
            </li>
            <li>
                <h3>Company secretarial</h3>
                <p>Director registers, Form filings, share capital records, and incorporation lifecycle support.</p>
            </li>
            <li>
                <h3>Charges & securities</h3>
                <p>Structured tracking of hypothecation, mortgages, and satisfaction of charges against company assets.</p>
            </li>
        </ul>
    </div>
</section>

<footer class="site-footer">
    <div class="container">
        © <?= date('Y') ?> <?= View::e($app['name'] ?? 'Velox') ?>. Audit & company secretarial practice.
    </div>
</footer>

<script>
(() => {
  const messages = [
    {
      title: 'Compliance clarity for Pakistan businesses',
      subtitle: 'From incorporation lifecycle support to securities tracking, Velox keeps statutory work moving.'
    },
    {
      title: 'Independent audit built for growing companies',
      subtitle: 'Statutory assurance, company secretarial discipline, and charge monitoring in one professional practice.'
    },
    {
      title: 'Company records that stay board-ready',
      subtitle: 'Keep directors, capital, filings, and charges organised with clear operational oversight.'
    },
    {
      title: 'One portal. Complete company control.',
      subtitle: 'Staff can search companies, review directors, and inspect charge histories from a single dashboard.'
    }
  ];

  const root = document.querySelector('[data-hero-rotator]');
  const titleEl = document.querySelector('[data-hero-title]');
  const subEl = document.querySelector('[data-hero-sub]');
  if (root && titleEl && subEl) {
    let index = 0;
    setInterval(() => {
      root.classList.add('is-fading');
      setTimeout(() => {
        index = (index + 1) % messages.length;
        titleEl.textContent = messages[index].title;
        subEl.textContent = messages[index].subtitle;
        root.classList.remove('is-fading');
      }, 280);
    }, 3000);
  }
})();
</script>
<?php require __DIR__ . '/partials/topbar_script.php'; ?>
