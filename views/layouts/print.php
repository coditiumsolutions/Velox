<?php
use Velox\View;
/** @var string $content */
/** @var string $title */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($title ?? 'Search Report') ?></title>
    <link rel="stylesheet" href="/assets/css/app.css?v=202612241353">
</head>
<body class="report-print-body">
<?= $content ?>
</body>
</html>
