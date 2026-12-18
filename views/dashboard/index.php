<?php
use Velox\View;
/** @var array{companies:int,directors:int,charges:int,banks:int} $stats */
/** @var array<string, array{labels: list<string>, values: list<int>}> $charts */
$chartsJson = json_encode($charts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS);
?>
<div class="stat-row">
    <a class="stat" href="/companies">
        <div class="label">Companies</div>
        <div class="value"><?= (int) $stats['companies'] ?></div>
    </a>
    <div class="stat">
        <div class="label">Directors</div>
        <div class="value"><?= (int) $stats['directors'] ?></div>
    </div>
    <div class="stat">
        <div class="label">Charges</div>
        <div class="value"><?= (int) $stats['charges'] ?></div>
    </div>
    <div class="stat">
        <div class="label">Banks</div>
        <div class="value"><?= (int) $stats['banks'] ?></div>
    </div>
</div>

<section class="chart-grid" aria-label="Dashboard charts">
    <article class="chart-card">
        <header class="chart-card-head">
            <h2>Records overview</h2>
            <p class="muted">Bar chart of companies, directors, charges and banks</p>
        </header>
        <div class="chart-canvas-wrap">
            <canvas id="chart-overview" height="220"></canvas>
        </div>
    </article>

    <article class="chart-card">
        <header class="chart-card-head">
            <h2>Directors by company</h2>
            <p class="muted">Pie chart of the top companies by director count</p>
        </header>
        <div class="chart-canvas-wrap chart-canvas-wrap-pie">
            <canvas id="chart-directors" height="220"></canvas>
        </div>
    </article>

    <article class="chart-card">
        <header class="chart-card-head">
            <h2>Charges by company</h2>
            <p class="muted">Horizontal bar chart of the top companies by charges</p>
        </header>
        <div class="chart-canvas-wrap">
            <canvas id="chart-charges" height="220"></canvas>
        </div>
    </article>

    <article class="chart-card">
        <header class="chart-card-head">
            <h2>Incorporations by year</h2>
            <p class="muted">Line chart of company formations over time</p>
        </header>
        <div class="chart-canvas-wrap">
            <canvas id="chart-years" height="220"></canvas>
        </div>
    </article>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
<script>
(() => {
  const data = <?= $chartsJson ?: '{}' ?>;
  if (!window.Chart || !data) return;

  const navy = '#0b1f3a';
  const gold = '#c4a035';
  const teal = '#1f6f5b';
  const slate = '#5e716c';
  const palette = [navy, gold, teal, '#8a3b2c', '#3b6ea5', '#6b4f9a', '#c46b2f', '#2f8f7a'];

  const shortLabel = (label, max = 28) => {
    const text = String(label ?? '');
    return text.length > max ? text.slice(0, max - 1) + '…' : text;
  };

  const emptyPlugin = {
    id: 'emptyState',
    afterDraw(chart) {
      const values = chart.data.datasets?.[0]?.data || [];
      const hasData = values.some((v) => Number(v) > 0);
      if (hasData) return;
      const { ctx, chartArea } = chart;
      if (!chartArea) return;
      ctx.save();
      ctx.fillStyle = slate;
      ctx.font = '500 14px Figtree, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('No data available', (chartArea.left + chartArea.right) / 2, (chartArea.top + chartArea.bottom) / 2);
      ctx.restore();
    }
  };

  const baseOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { labels: { color: navy, boxWidth: 12, font: { family: 'Figtree, sans-serif' } } },
      tooltip: { titleFont: { family: 'Figtree, sans-serif' }, bodyFont: { family: 'Figtree, sans-serif' } }
    }
  };

  new Chart(document.getElementById('chart-overview'), {
    type: 'bar',
    plugins: [emptyPlugin],
    data: {
      labels: data.overview?.labels || [],
      datasets: [{
        label: 'Records',
        data: data.overview?.values || [],
        backgroundColor: [navy, gold, teal, '#3b6ea5'],
        borderRadius: 8,
        maxBarThickness: 48
      }]
    },
    options: {
      ...baseOptions,
      plugins: { ...baseOptions.plugins, legend: { display: false } },
      scales: {
        x: { ticks: { color: slate }, grid: { display: false } },
        y: { beginAtZero: true, ticks: { color: slate, precision: 0 }, grid: { color: 'rgba(11,31,58,0.08)' } }
      }
    }
  });

  new Chart(document.getElementById('chart-directors'), {
    type: 'pie',
    plugins: [emptyPlugin],
    data: {
      labels: (data.topDirectors?.labels || []).map((l) => shortLabel(l, 24)),
      datasets: [{
        data: data.topDirectors?.values || [],
        backgroundColor: palette,
        borderColor: '#ffffff',
        borderWidth: 2
      }]
    },
    options: {
      ...baseOptions,
      plugins: {
        ...baseOptions.plugins,
        legend: { position: 'bottom', labels: { color: navy, boxWidth: 10, font: { size: 11, family: 'Figtree, sans-serif' } } }
      }
    }
  });

  new Chart(document.getElementById('chart-charges'), {
    type: 'bar',
    plugins: [emptyPlugin],
    data: {
      labels: (data.topCharges?.labels || []).map((l) => shortLabel(l, 22)),
      datasets: [{
        label: 'Charges',
        data: data.topCharges?.values || [],
        backgroundColor: gold,
        borderRadius: 8,
        maxBarThickness: 28
      }]
    },
    options: {
      ...baseOptions,
      indexAxis: 'y',
      plugins: { ...baseOptions.plugins, legend: { display: false } },
      scales: {
        x: { beginAtZero: true, ticks: { color: slate, precision: 0 }, grid: { color: 'rgba(11,31,58,0.08)' } },
        y: { ticks: { color: slate, font: { size: 11 } }, grid: { display: false } }
      }
    }
  });

  new Chart(document.getElementById('chart-years'), {
    type: 'line',
    plugins: [emptyPlugin],
    data: {
      labels: data.incorporationYears?.labels || [],
      datasets: [{
        label: 'Companies',
        data: data.incorporationYears?.values || [],
        borderColor: navy,
        backgroundColor: 'rgba(196, 160, 53, 0.22)',
        pointBackgroundColor: gold,
        pointBorderColor: navy,
        pointRadius: 4,
        fill: true,
        tension: 0.35
      }]
    },
    options: {
      ...baseOptions,
      plugins: { ...baseOptions.plugins, legend: { display: false } },
      scales: {
        x: { ticks: { color: slate, maxRotation: 45, minRotation: 0 }, grid: { display: false } },
        y: { beginAtZero: true, ticks: { color: slate, precision: 0 }, grid: { color: 'rgba(11,31,58,0.08)' } }
      }
    }
  });
})();
</script>
