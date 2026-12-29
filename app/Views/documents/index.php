<?php
$perPage = 10;
$showingFrom = $total === 0 ? 0 : (($page - 1) * $perPage) + 1;
$showingTo = min($total, $page * $perPage);
$newType = in_array($newDocumentType, ['quotation', 'invoice', 'receipt'], true) ? $newDocumentType : 'invoice';
$baseFilterQuery = array_filter(['q' => $q, 'customer_id' => $customerId > 0 ? $customerId : ''], static fn ($v): bool => $v !== '' && $v !== null);
$tabs = [
    ['key' => 'all', 'label' => t('All documents'), 'count' => $totalCount, 'tone' => 'all'],
    ['key' => 'quotation', 'label' => t('Quotations'), 'count' => $typeCounts['quotation'] ?? 0, 'tone' => 'violet'],
    ['key' => 'invoice', 'label' => t('Invoices'), 'count' => $typeCounts['invoice'] ?? 0, 'tone' => 'blue'],
    ['key' => 'receipt', 'label' => t('Receipts'), 'count' => $typeCounts['receipt'] ?? 0, 'tone' => 'green'],
];
$hasFilters = $activeType !== 'all' || $activeStatus !== '' || $q !== '' || $customerId > 0;
$clearQuery = array_filter(['type' => $activeType !== 'all' ? $activeType : ''], static fn ($v): bool => $v !== '');
$canWrite = can_write_company();
$newButtonLabel = match ($newType) {
    'quotation' => t('New quotation'),
    'receipt' => t('New receipt'),
    default => t('New invoice'),
};
?>
<div class="page-head">
    <div>
        <span class="eyebrow"><?= icon('layers') ?> <?= e(t('Workspace')) ?></span>
        <h1><?= e(t('Documents')) ?></h1>
        <p><?= e(t('Every quotation, invoice and receipt for :company.', ['company' => $company['name']])) ?></p>
    </div>
    <div class="page-actions">
        <?php if ($canWrite): ?>
        <a class="btn btn-primary" href="<?= url('/documents/create', ['type' => $newType]) ?>"><?= icon('plus') ?> <?= e($newButtonLabel) ?></a>
        <?php else: ?>
        <span class="role-chip"><?= icon('eye') ?> <?= e(t('Read-only access')) ?></span>
        <?php endif; ?>
    </div>
</div>

<div class="doc-tabs" role="tablist" aria-label="<?= e(t('Document type')) ?>">
    <?php foreach ($tabs as $tab): ?>
        <?php
        $isActive = $activeType === $tab['key'];
        $tabQuery = $baseFilterQuery;
        if ($tab['key'] !== 'all') {
            $tabQuery = array_merge(['type' => $tab['key']], $tabQuery);
        }
        ?>
        <a class="doc-tab <?= $isActive ? 'active' : '' ?> doc-tab-<?= e($tab['tone']) ?>" href="<?= e(url('/documents', $tabQuery)) ?>" role="tab" aria-selected="<?= $isActive ? 'true' : 'false' ?>">
            <?php if ($tab['key'] !== 'all'): ?><span class="doc-tab-dot tone-<?= e($tab['tone']) ?>"></span><?php endif; ?>
            <span><?= e($tab['label']) ?></span>
            <span class="doc-tab-count"><?= number_format((int) $tab['count']) ?></span>
        </a>
    <?php endforeach; ?>
</div>

<section class="card list-card">
    <div class="list-toolbar docs-toolbar">
        <form method="get" action="<?= url('/documents') ?>" class="docs-filter-form" role="search">
            <?php if ($activeType !== 'all'): ?><input type="hidden" name="type" value="<?= e($activeType) ?>"><?php endif; ?>
            <?php if ($customerId > 0): ?><input type="hidden" name="customer_id" value="<?= (int) $customerId ?>"><?php endif; ?>
            <div class="search-form">
                <div class="input-icon">
                    <?= icon('search') ?>
                    <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('Search number, customer or reference…')) ?>" aria-label="<?= e(t('Search documents')) ?>">
                </div>
                <button type="submit" class="btn btn-white btn-sm"><?= e(t('Search')) ?></button>
            </div>
            <div class="select-wrap select-sm">
                <select name="status" data-auto-submit aria-label="<?= e(t('Filter by status')) ?>">
                    <option value=""><?= e(t('All statuses')) ?></option>
                    <?php foreach ($statusOptions as $statusKey => $statusLabel): ?>
                        <option value="<?= e($statusKey) ?>" <?= $activeStatus === $statusKey ? 'selected' : '' ?>><?= e($statusLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= icon('chevron-down') ?>
            </div>
            <?php if ($activeStatus !== '' || $q !== '' || $customerId > 0): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/documents', $clearQuery)) ?>"><?= icon('x') ?> <?= e(t('Clear filters')) ?></a>
            <?php endif; ?>
        </form>
        <span class="result-count"><?= e(tn(':count result', ':count results', $total)) ?></span>
    </div>

    <?php if ($customerId > 0): ?>
    <div class="active-filters">
        <span class="filter-chip">
            <?= icon('users') ?> <?= e(t('Customer:')) ?> <strong><?= e($customerName) ?></strong>
            <a href="<?= e(url('/documents', array_merge($queryParams, ['customer_id' => null]))) ?>" aria-label="<?= e(t('Remove customer filter')) ?>"><?= icon('x') ?></a>
        </span>
    </div>
    <?php endif; ?>

    <?php if (empty($documents)): ?>
        <div class="empty-state">
            <span class="empty-icon tone-indigo"><?= icon('file') ?></span>
            <h2><?= e($hasFilters ? t('No documents match these filters') : t('No documents yet')) ?></h2>
            <p><?= e($hasFilters ? t('Try clearing a filter or searching for a different number, customer or reference.') : t('Create your first quotation, invoice or receipt and it will appear here.')) ?></p>
            <?php if ($hasFilters): ?>
                <a class="btn btn-white" href="<?= e(url('/documents', $clearQuery)) ?>"><?= e(t('Clear filters')) ?></a>
            <?php endif; ?>
            <?php if ($canWrite): ?>
            <a class="btn btn-primary" href="<?= url('/documents/create', ['type' => $newType]) ?>"><?= icon('plus') ?> <?= e($newButtonLabel) ?></a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table docs-table">
                <thead>
                    <tr>
                        <th><?= e(t('Document')) ?></th>
                        <th><?= e(t('Customer')) ?></th>
                        <th><?= e(t('Issued')) ?></th>
                        <th><?= e(t('Due / valid until')) ?></th>
                        <th><?= e(t('Status')) ?></th>
                        <th class="text-right"><?= e(t('Total')) ?></th>
                        <th><span class="sr-only"><?= e(t('Open')) ?></span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                    <?php $type = (string) $doc['type']; ?>
                    <tr>
                        <td>
                            <a class="doc-cell" href="<?= url('/documents/' . (int) $doc['id']) ?>">
                                <?= doc_type_icon($type) ?>
                                <span>
                                    <strong><?= e($doc['number']) ?></strong>
                                    <small><?= e(doc_type_meta($type)['label']) ?><?= !empty($doc['reference']) ? ' · ' . e($doc['reference']) : '' ?></small>
                                </span>
                            </a>
                        </td>
                        <td><?= e($doc['customer_name'] ?? '—') ?></td>
                        <td class="nowrap"><?= e(format_date($doc['issue_date'])) ?></td>
                        <td class="nowrap">
                            <?php if (!empty($doc['due_date'])): ?>
                                <?= e(format_date($doc['due_date'])) ?>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td><?= status_badge($doc) ?></td>
                        <td class="text-right"><strong class="money-strong"><?= e(money($doc['total'], (string) $doc['currency'])) ?></strong></td>
                        <td class="text-right">
                            <a class="icon-btn icon-btn-quiet" href="<?= url('/documents/' . (int) $doc['id']) ?>" aria-label="<?= e(t('Open :number', ['number' => $doc['number']])) ?>" title="<?= e(t('Open document')) ?>"><?= icon('chevron-right') ?></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="list-foot">
            <span><?= e(t('Showing :from–:to of :total', ['from' => $showingFrom, 'to' => $showingTo, 'total' => number_format($total)])) ?></span>
            <?php if ($pages > 1): ?>
            <nav class="pagination pagination-compact" aria-label="<?= e(t('Document pages')) ?>">
                <?php if ($page > 1): ?>
                    <a class="page-btn" href="<?= e(url('/documents', array_merge($queryParams, ['page' => $page - 1]))) ?>" aria-label="<?= e(t('Previous page')) ?>"><?= icon('chevron-left') ?></a>
                <?php endif; ?>
                <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?>
                    <a class="page-btn <?= $p === $page ? 'active' : '' ?>" href="<?= e(url('/documents', array_merge($queryParams, ['page' => $p]))) ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($page < $pages): ?>
                    <a class="page-btn" href="<?= e(url('/documents', array_merge($queryParams, ['page' => $page + 1]))) ?>" aria-label="<?= e(t('Next page')) ?>"><?= icon('chevron-right') ?></a>
                <?php endif; ?>
            </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
