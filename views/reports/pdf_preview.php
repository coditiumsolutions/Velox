<?php
use Velox\View;
/** @var array<string, mixed> $company */

$companyId = (int) $company['CompanyID'];
$fileUrl = '/reports/' . $companyId . '/pdf/file';
?>
<style>
    .report-pdf-wrap { max-width: 640px; margin: 3rem auto; padding: 0 1rem; }
    .report-pdf-actions { display: flex; gap: 0.6rem; flex-wrap: wrap; margin-top: 1rem; }
</style>
<div class="report-pdf-wrap">
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Search Report (PDF)</h2>
                <div class="muted"><?= View::e((string) $company['CompanyName']) ?> — Reg. No <?= View::e((string) $company['RegistrationNo']) ?></div>
            </div>
        </div>

        <p class="muted">The PDF is generated from the company's current records each time you open or download it.</p>

        <div class="report-pdf-actions">
            <a class="btn btn-accent" href="<?= $fileUrl ?>" target="_blank" rel="noopener">Open PDF</a>
            <a class="btn btn-ghost" href="<?= $fileUrl ?>?download=1">Download</a>
            <a class="btn btn-ghost" href="/reports/<?= $companyId ?>" target="_blank" rel="noopener">HTML report</a>
            <a class="btn btn-ghost" href="/companies/<?= $companyId ?>?tab=reportpage">← Back to company</a>
        </div>
    </section>
</div>
