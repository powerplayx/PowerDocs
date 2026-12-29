<?php
$title = $title ?? (string) config('app.name', 'PowerDocs');
$user = auth_user();
$company = current_company();
$route = current_route();
$companies = user_companies();
$isDocsArea = $route === '/documents' || str_starts_with($route, '/documents/');
$activeType = '';
if ($route === '/documents') {
    $activeType = (string) ($_GET['type'] ?? '');
} elseif ($route === '/documents/create') {
    $activeType = (string) ($_GET['type'] ?? 'invoice');
}
if ($isDocsArea && !in_array($activeType, ['quotation', 'invoice', 'receipt'], true)) {
    $activeType = '';
}
$allDocsActive = ($route === '/documents' && $activeType === '')
    || ($isDocsArea && $route !== '/documents' && $route !== '/documents/create');
$platformAdmin = $user !== null && is_platform_admin();
$companyWritable = $company !== null && can_write_company();
$roleLabel = $company ? role_label((string) $company['role']) : '';
$brandUrl = $company ? url('/dashboard') : ($platformAdmin ? url('/admin/documents') : url('/'));
?>
<!doctype html>
<html lang="<?= e(locale()) ?>" data-theme="<?= e(theme()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(config('app.name', 'PowerDocs')) ?></title>
    <meta name="theme-color" content="<?= theme() === 'dark' ? '#0b1020' : '#f5f6fa' ?>">
    <link rel="icon" href="<?= asset('favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="app-body">
<a class="skip-link" href="#main-content"><?= e(t('Skip to content')) ?></a>
<div class="app-shell">
    <aside class="sidebar" id="sidebar" aria-label="<?= e(t('Sidebar navigation')) ?>">
        <div class="sidebar-head">
            <a class="brand" href="<?= e($brandUrl) ?>">
                <?= brand_mark() ?>
                <span>Power<span class="brand-accent">Docs</span></span>
            </a>
            <button class="icon-btn sidebar-close" type="button" data-sidebar-close aria-label="<?= e(t('Close navigation')) ?>"><?= icon('x') ?></button>
        </div>

        <nav class="sidebar-nav">
            <?php if ($platformAdmin): ?>
            <div class="nav-label"><?= e(t('Administration')) ?></div>
            <a class="nav-item <?= str_starts_with($route, '/admin') ? 'active' : '' ?>" href="<?= url('/admin/documents') ?>">
                <?= icon('shield') ?><span><?= e(t('All company documents')) ?></span>
            </a>
            <?php endif; ?>

            <?php if ($company): ?>
            <div class="nav-label"><?= e(t('Workspace')) ?></div>
            <a class="nav-item <?= $route === '/dashboard' ? 'active' : '' ?>" href="<?= url('/dashboard') ?>">
                <?= icon('grid') ?><span><?= e(t('Dashboard')) ?></span>
            </a>
            <a class="nav-item <?= $allDocsActive ? 'active' : '' ?>" href="<?= url('/documents') ?>">
                <?= icon('layers') ?><span><?= e(t('All documents')) ?></span>
            </a>

            <div class="nav-label"><?= e(t('Documents')) ?></div>
            <a class="nav-item <?= $activeType === 'quotation' ? 'active' : '' ?>" href="<?= url('/documents', ['type' => 'quotation']) ?>">
                <span class="nav-dot tone-violet"></span><span><?= e(t('Quotations')) ?></span>
            </a>
            <a class="nav-item <?= $activeType === 'invoice' ? 'active' : '' ?>" href="<?= url('/documents', ['type' => 'invoice']) ?>">
                <span class="nav-dot tone-blue"></span><span><?= e(t('Invoices')) ?></span>
            </a>
            <a class="nav-item <?= $activeType === 'receipt' ? 'active' : '' ?>" href="<?= url('/documents', ['type' => 'receipt']) ?>">
                <span class="nav-dot tone-green"></span><span><?= e(t('Receipts')) ?></span>
            </a>

            <div class="nav-label"><?= e(t('Manage')) ?></div>
            <a class="nav-item <?= ($route === '/customers' || str_starts_with($route, '/customers/')) ? 'active' : '' ?>" href="<?= url('/customers') ?>">
                <?= icon('users') ?><span><?= e(t('Customers')) ?></span>
            </a>
            <a class="nav-item <?= str_starts_with($route, '/company') ? 'active' : '' ?>" href="<?= url('/company') ?>">
                <?= icon('settings') ?><span><?= e(t('Company settings')) ?></span>
            </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-foot">
            <?php if ($company): ?>
            <div class="sidebar-promo">
                <span class="promo-icon"><?= icon('building') ?></span>
                <strong><?= e(t('Another company?')) ?></strong>
                <p><?= e(t('Keep its documents, customers and branding completely separate.')) ?></p>
                <a class="btn btn-white btn-sm btn-block" href="<?= url('/companies/create') ?>"><?= icon('plus') ?> <?= e(t('Add a company')) ?></a>
            </div>
            <?php elseif ($platformAdmin): ?>
            <div class="sidebar-promo">
                <span class="promo-icon"><?= icon('shield') ?></span>
                <strong><?= e(t('Platform Administrator')) ?></strong>
                <p><?= e(t('Read-only oversight of documents across every company in PowerDocs.')) ?></p>
            </div>
            <?php endif; ?>
            <div class="sidebar-prefs">
                <?php partial('partials.preferences'); ?>
            </div>
            <?php if ($user): ?>
            <div class="sidebar-user">
                <span class="avatar"><?= e(initials((string) $user['full_name'])) ?></span>
                <div class="sidebar-user-text">
                    <strong><?= e($user['full_name']) ?></strong>
                    <small><?= e($user['email']) ?></small>
                </div>
                <form method="post" action="<?= url('/logout') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="icon-btn icon-btn-quiet" aria-label="<?= e(t('Sign out')) ?>" title="<?= e(t('Sign out')) ?>"><?= icon('logout') ?></button>
                </form>
            </div>
            <?php endif; ?>
            <div class="sidebar-version"><?= e(config('app.name', 'PowerDocs')) ?> v<?= e(app_version()) ?></div>
        </div>
    </aside>
    <div class="sidebar-overlay" data-sidebar-close></div>

    <div class="app-main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="icon-btn mobile-menu-btn" type="button" data-sidebar-toggle aria-label="<?= e(t('Open navigation')) ?>" aria-controls="sidebar"><?= icon('menu') ?></button>
                <?php if ($company): ?>
                <div class="dropdown" data-dropdown>
                    <button class="company-switch" type="button" data-dropdown-toggle aria-haspopup="true" aria-expanded="false">
                        <?= company_avatar($company) ?>
                        <span class="company-switch-text">
                            <strong><?= e($company['name']) ?></strong>
                            <small><?= e(t(':role workspace', ['role' => $roleLabel])) ?></small>
                        </span>
                        <?= icon('chevron-down', 'company-switch-chevron') ?>
                    </button>
                    <div class="dropdown-menu company-menu" data-dropdown-menu>
                        <div class="dropdown-heading"><?= e(t('Your companies')) ?></div>
                        <?php foreach ($companies as $co): ?>
                        <form method="post" action="<?= url('/companies/switch') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="company_id" value="<?= (int) $co['id'] ?>">
                            <button type="submit" class="dropdown-item company-option <?= (int) $co['id'] === (int) $company['id'] ? 'is-current' : '' ?>">
                                <?= company_avatar($co, 'company-avatar-sm') ?>
                                <span class="dropdown-item-text">
                                    <strong><?= e($co['name']) ?></strong>
                                    <small><?= e(role_label((string) $co['role'])) ?></small>
                                </span>
                                <?php if ((int) $co['id'] === (int) $company['id']): ?><span class="current-check"><?= icon('check') ?></span><?php endif; ?>
                            </button>
                        </form>
                        <?php endforeach; ?>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="<?= url('/companies/create') ?>">
                            <span class="dropdown-item-icon"><?= icon('plus') ?></span>
                            <span class="dropdown-item-text">
                                <strong><?= e(t('Create a new company')) ?></strong>
                                <small><?= e(t('Separate documents, customers & settings')) ?></small>
                            </span>
                        </a>
                    </div>
                </div>
                <?php elseif ($platformAdmin): ?>
                <span class="role-chip role-chip-admin"><?= icon('shield') ?> <?= e(t('Platform Administrator')) ?></span>
                <?php endif; ?>
            </div>
            <div class="topbar-right">
                <div class="topbar-prefs">
                    <?php partial('partials.preferences'); ?>
                </div>
                <?php if ($company && $companyWritable): ?>
                <div class="dropdown" data-dropdown>
                    <button class="btn btn-primary btn-sm" type="button" data-dropdown-toggle aria-haspopup="true" aria-expanded="false">
                        <?= icon('plus') ?><span><?= e(t('New document')) ?></span><?= icon('chevron-down', 'btn-caret') ?>
                    </button>
                    <div class="dropdown-menu new-doc-menu new-doc-menu-right" data-dropdown-menu>
                        <div class="dropdown-heading"><?= e(t('Create a document')) ?></div>
                        <a class="dropdown-item" href="<?= url('/documents/create', ['type' => 'quotation']) ?>">
                            <span class="type-icon tone-violet"><?= icon('edit') ?></span>
                            <span class="dropdown-item-text"><strong><?= e(t('Quotation')) ?></strong><small><?= e(t('Price a project or proposal')) ?></small></span>
                        </a>
                        <a class="dropdown-item" href="<?= url('/documents/create', ['type' => 'invoice']) ?>">
                            <span class="type-icon tone-blue"><?= icon('file') ?></span>
                            <span class="dropdown-item-text"><strong><?= e(t('Invoice')) ?></strong><small><?= e(t('Bill a customer for your work')) ?></small></span>
                        </a>
                        <a class="dropdown-item" href="<?= url('/documents/create', ['type' => 'receipt']) ?>">
                            <span class="type-icon tone-green"><?= icon('receipt') ?></span>
                            <span class="dropdown-item-text"><strong><?= e(t('Receipt')) ?></strong><small><?= e(t('Confirm a payment you received')) ?></small></span>
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </header>

        <main class="page" id="main-content">
            <?= $content ?>
        </main>
    </div>
</div>
<?php partial('partials.flashes', ['flashes' => $flashes]); ?>
<script src="<?= asset('assets/js/app.js') ?>" defer></script>
</body>
</html>
