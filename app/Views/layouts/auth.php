<?php
$title = $title ?? (string) config('app.name', 'PowerDocs');
$backUrl = $backUrl ?? url('/');
$backLabel = $backLabel ?? t('Back to home');
?>
<!doctype html>
<html lang="<?= e(locale()) ?>" data-theme="<?= e(theme()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(config('app.name', 'PowerDocs')) ?></title>
    <meta name="description" content="<?= e($metaDescription ?? t('PowerDocs — a calmer way to run quotations, invoices and receipts across every company.')) ?>">
    <meta name="theme-color" content="#4f46e5">
    <link rel="icon" href="<?= asset('favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="auth-body">
<a class="skip-link" href="#auth-content"><?= e(t('Skip to form')) ?></a>
<div class="auth-shell">
    <aside class="auth-brand" aria-label="About PowerDocs">
        <div class="auth-brand-glow auth-brand-glow-one"></div>
        <div class="auth-brand-glow auth-brand-glow-two"></div>
        <a class="brand brand-on-dark" href="<?= url('/') ?>">
            <?= brand_mark() ?>
            <span>Power<span class="brand-accent">Docs</span></span>
        </a>
        <div class="auth-brand-copy">
            <span class="eyebrow eyebrow-on-dark"><span class="pulse-dot"></span> <?= e(t('Multi-company document workspace')) ?></span>
            <h1><?= e(t('Quotes out.')) ?><br><?= e(t('Invoices paid.')) ?><br><em><?= e(t('Receipts ready.')) ?></em></h1>
            <p class="auth-brand-lead"><?= e(t('One calm place for every company you run. Create polished documents, convert them in a click and keep every payment connected.')) ?></p>
            <ul class="auth-points">
                <li><span><?= icon('check') ?></span> <?= e(t('Quotations that turn into invoices')) ?></li>
                <li><span><?= icon('check') ?></span> <?= e(t('Invoices that issue receipts on payment')) ?></li>
                <li><span><?= icon('check') ?></span> <?= e(t('Separate books for every company')) ?></li>
            </ul>
        </div>
        <div class="auth-brand-bottom">
            <div class="auth-preview-card">
                <div class="auth-preview-top">
                    <span class="auth-preview-type"><?= e(t('Invoice')) ?></span>
                    <span class="badge badge-green"><?= e(t('Paid')) ?></span>
                </div>
                <div class="auth-preview-number">INV-2026-0042</div>
                <div class="auth-preview-meta">
                    <span>Northwind Studio</span>
                    <strong>$4,820.00</strong>
                </div>
                <div class="auth-preview-bar"><span></span></div>
            </div>
            <p class="auth-trust"><?= icon('shield') ?> <?= e(t('Email-verified accounts · CSRF-protected forms · Tenant-isolated data')) ?></p>
        </div>
    </aside>

    <main class="auth-panel" id="auth-content">
        <div class="auth-panel-top">
            <a class="brand auth-mobile-brand" href="<?= url('/') ?>">
                <?= brand_mark() ?>
                <span>Power<span class="brand-accent">Docs</span></span>
            </a>
            <div class="auth-top-right">
                <?php partial('partials.preferences'); ?>
                <a class="back-link" href="<?= e($backUrl) ?>"><?= icon('arrow-left') ?> <?= e($backLabel) ?></a>
            </div>
        </div>
        <div class="auth-card">
            <?= $content ?>
        </div>
        <p class="auth-legal">© <?= date('Y') ?> <?= e(config('app.name', 'PowerDocs')) ?>. <?= e(t('Built for tidy businesses.')) ?> · v<?= e(app_version()) ?></p>
    </main>
</div>
<?php partial('partials.flashes', ['flashes' => $flashes]); ?>
<script src="<?= asset('assets/js/app.js') ?>" defer></script>
</body>
</html>
