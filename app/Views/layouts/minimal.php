<?php
$title = $title ?? (string) config('app.name', 'PowerDocs');
?>
<!doctype html>
<html lang="<?= e(locale()) ?>" data-theme="<?= e(theme()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(config('app.name', 'PowerDocs')) ?></title>
    <link rel="icon" href="<?= asset('favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="minimal-body">
    <?= $content ?>
    <script src="<?= asset('assets/js/app.js') ?>" defer></script>
</body>
</html>
