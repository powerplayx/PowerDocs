<?php
$title = $title ?? (string) config('app.name', 'PowerDocs');
$bodyClass = $bodyClass ?? '';
?>
<!doctype html>
<html lang="<?= e(locale()) ?>" data-theme="<?= e(theme()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($metaDescription ?? t('PowerDocs — quotations, invoices and receipts for every company you run.')) ?>">
    <meta name="theme-color" content="#4f46e5">
    <link rel="icon" href="<?= asset('favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<?= $content ?>
<?php partial('partials.flashes', ['flashes' => $flashes]); ?>
<script src="<?= asset('assets/js/app.js') ?>" defer></script>
</body>
</html>
