<?php
use Velox\View;
/** @var array{type:string,message:string}|null $flash */
/** @var array{imported:int,updated:int,skipped:int,errors:list<string>}|null $importResult */
?>
<?php if (!empty($flash)): ?>
    <div class="flash flash-<?= View::e($flash['type'] === 'error' ? 'error' : $flash['type']) ?>">
        <?= View::e($flash['message']) ?>
    </div>
<?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Excel company upload</h2>
            <div class="muted">Upload .xlsx or .csv to add or update companies</div>
        </div>
        <a class="btn btn-ghost" href="/excel/template">Download template</a>
    </div>

    <div class="excel-help">
        <p class="muted">
            Required columns: <strong>Registration No</strong>, <strong>Company</strong>.
            Optional: Registered Office, Province, Date Incorporated, Paid Up Shares, Authorized Capital,
            Number of Shares, Share, Paid Up Capital, Share Paid-up, Line of Business, Chief Executive, Company Secretary, Auditor, Legal Advisor.
            Existing registration numbers are updated; new ones are inserted.
        </p>
    </div>

    <form method="post" action="/excel/upload" enctype="multipart/form-data" class="setup-form">
        <input type="hidden" name="_token" value="<?= View::e((string) ($_SESSION['_csrf'] ?? '')) ?>">
        <div class="form-group">
            <label for="excel_file">Excel / CSV file</label>
            <input id="excel_file" type="file" name="excel_file" accept=".xlsx,.csv,text/csv" required>
        </div>
        <div class="form-actions">
            <button class="btn btn-accent" type="submit">Upload companies</button>
            <a class="btn btn-ghost" href="/companies">View companies</a>
        </div>
    </form>

    <?php if (!empty($importResult) && !empty($importResult['errors'])): ?>
        <div class="excel-errors">
            <h3>Import notes</h3>
            <ul>
                <?php foreach (array_slice($importResult['errors'], 0, 30) as $error): ?>
                    <li><?= View::e($error) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if (count($importResult['errors']) > 30): ?>
                <p class="muted">Showing first 30 of <?= count($importResult['errors']) ?> messages.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
