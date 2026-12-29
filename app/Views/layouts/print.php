<?php
$title = $title ?? (string) config('app.name', 'PowerDocs');
$isPublic = $isPublic ?? false;
$backUrl = $backUrl ?? null;
?>
<!doctype html>
<html lang="<?= e(locale()) ?>" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="<?= asset('favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="print-body">
<header class="print-toolbar no-print">
    <div class="print-toolbar-left">
        <?php if ($backUrl !== null): ?>
        <a class="btn btn-white btn-sm" href="<?= e($backUrl) ?>"><?= icon('arrow-left') ?> <?= e(t('Back to document')) ?></a>
        <?php endif; ?>
        <?php if ($isPublic): ?>
        <a class="brand brand-sm" href="<?= url('/') ?>"><?= brand_mark() ?><span>Power<span class="brand-accent">Docs</span></span></a>
        <span class="print-toolbar-note"><?= e(t('Shared document')) ?></span>
        <?php endif; ?>
    </div>
    <div class="print-toolbar-right">
        <span class="print-hint"><?= e(t('Choose “Save as PDF” in the print dialog to download.')) ?></span>
        <button type="button" class="btn btn-primary btn-sm" data-print><?= icon('printer') ?> <?= e(t('Print / Save PDF')) ?></button>
    </div>
</header>
<main class="print-stage">
    <?= $content ?>
</main>
<?php if (!$isPublic): ?>
<div class="print-foot no-print"><?= e(t('Private workspace view · :title', ['title' => $title])) ?></div>
<?php endif; ?>
<script src="<?= asset('assets/js/app.js') ?>" defer></script>
</body>
</html>
