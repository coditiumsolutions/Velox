<?php
/** @var array{companies:int,directors:int,charges:int,banks:int} $stats */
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
