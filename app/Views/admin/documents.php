<?php
$perPage = 15;
$showingFrom = $total === 0 ? 0 : (($page - 1) * $perPage) + 1;
$showingTo = min($total, $page * $perPage);
$hasFilters = $q !== '' || $activeCompanyId > 0 || $activeType !== 'all';
$typeOptions = ['quotation' => t('Quotations'), 'invoice' => t('Invoices'), 'receipt' => t('Receipts')];
?>
<div class="page-head">
    <div>
        <span class="eyebrow"><?= icon('shield') ?> <?= e(t('Administration')) ?></span>
        <h1><?= e(t('All company documents')) ?></h1>
        <p><?= e(t('Read-only oversight across :companies companies and :documents documents.', ['companies' => $companyCount, 'documents' => number_format($totalDocuments)])) ?></p>
    </div>
    <div class="page-actions">
        <span class="role-chip role-chip-admin"><?= icon('shield') ?> <?= e(t('Platform Administrator')) ?></span>
    </div>
</div>

<div class="notice notice-info">
    <?= icon('shield') ?>
    <div>
        <strong><?= e(t('Read-only cross-company view')) ?></strong>
        <p><?= e(t('Open any document to preview or print it. Editing, payments, sharing and deletion stay with each company’s own team.')) ?></p>
    </div>
</div>

<section class="card list-card">
    <div class="list-toolbar docs-toolbar">
        <form method="get" action="<?= url('/admin/documents') ?>" class="docs-filter-form" role="search">
            <div class="search-form">
                <div class="input-icon">
                    <?= icon('search') ?>
                    <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('Search company, document, customer or reference…')) ?>" aria-label="<?= e(t('Search all company documents')) ?>">
                </div>
                <button type="submit" class="btn btn-white btn-sm"><?= e(t('Search')) ?></button>
            </div>
            <div class="select-wrap select-sm">
                <select name="company_id" data-auto-submit aria-label="<?= e(t('Filter by company')) ?>">
                    <option value=""><?= e(t('All companies')) ?></option>
                    <?php foreach ($companies as $co): ?>
                        <option value="<?= (int) $co['id'] ?>" <?= $activeCompanyId === (int) $co['id'] ? 'selected' : '' ?>><?= e($co['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= icon('chevron-down') ?>
            </div>
            <div class="select-wrap select-sm">
                <select name="type" data-auto-submit aria-label="<?= e(t('Filter by document type')) ?>">
                    <option value="all"><?= e(t('All document types')) ?></option>
                    <?php foreach ($typeOptions as $typeKey => $typeLabel): ?>
                        <option value="<?= e($typeKey) ?>" <?= $activeType === $typeKey ? 'selected' : '' ?>><?= e($typeLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= icon('chevron-down') ?>
            </div>
            <?php if ($hasFilters): ?>
                <a class="btn btn-ghost btn-sm" href="<?= url('/admin/documents') ?>"><?= icon('x') ?> <?= e(t('Clear filters')) ?></a>
            <?php endif; ?>
        </form>
        <span class="result-count"><?= e(tn(':count result', ':count results', $total)) ?></span>
    </div>

    <?php if (empty($documents)): ?>
        <div class="empty-state">
            <span class="empty-icon tone-indigo"><?= icon('shield') ?></span>
            <h2><?= e($hasFilters ? t('No documents match these filters') : t('No company documents yet')) ?></h2>
            <p><?= e($hasFilters ? t('Try another company, document type or search phrase.') : t('Once a company creates a quotation, invoice or receipt it will appear here for oversight.')) ?></p>
            <?php if ($hasFilters): ?>
                <a class="btn btn-white" href="<?= url('/admin/documents') ?>"><?= e(t('Clear filters')) ?></a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table admin-docs-table">
                <thead>
                    <tr>
                        <th><?= e(t('Company')) ?></th>
                        <th><?= e(t('Document')) ?></th>
                        <th><?= e(t('Customer')) ?></th>
                        <th><?= e(t('Issued')) ?></th>
                        <th><?= e(t('Status')) ?></th>
                        <th class="text-right"><?= e(t('Total')) ?></th>
                        <th><span class="sr-only"><?= e(t('Open')) ?></span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                    <?php $docType = (string) $doc['type']; $companyTone = (int) (((int) $doc['company_id']) % 5); ?>
                    <tr>
                        <td>
                            <div class="customer-cell">
                                <span class="company-avatar company-avatar-sm tone-<?= $companyTone ?>"><?= e(initials((string) $doc['company_name'])) ?></span>
                                <div>
                                    <strong><?= e($doc['company_name']) ?></strong>
                                    <small><?= e(t('Company #:id', ['id' => (int) $doc['company_id']])) ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <a class="doc-cell" href="<?= url('/admin/documents/' . (int) $doc['id']) ?>">
                                <?= doc_type_icon($docType) ?>
                                <span>
                                    <strong><?= e($doc['number']) ?></strong>
                                    <small><?= e(doc_type_meta($docType)['label']) ?><?= !empty($doc['reference']) ? ' · ' . e($doc['reference']) : '' ?></small>
                                </span>
                            </a>
                        </td>
                        <td><?= e($doc['customer_name'] ?? '—') ?></td>
                        <td class="nowrap"><?= e(format_date($doc['issue_date'])) ?></td>
                        <td><?= status_badge($doc) ?></td>
                        <td class="text-right"><strong class="money-strong"><?= e(money($doc['total'], (string) $doc['currency'])) ?></strong></td>
                        <td class="text-right">
                            <a class="icon-btn icon-btn-quiet" href="<?= url('/admin/documents/' . (int) $doc['id']) ?>" aria-label="<?= e(t('Open :number', ['number' => $doc['number']])) ?>" title="<?= e(t('Open read-only document')) ?>"><?= icon('chevron-right') ?></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="list-foot">
            <span><?= e(t('Showing :from–:to of :total', ['from' => $showingFrom, 'to' => $showingTo, 'total' => number_format($total)])) ?></span>
            <?php if ($pages > 1): ?>
            <nav class="pagination pagination-compact" aria-label="<?= e(t('All company documents pages')) ?>">
                <?php if ($page > 1): ?>
                    <a class="page-btn" href="<?= e(url('/admin/documents', array_merge($queryParams, ['page' => $page - 1]))) ?>" aria-label="<?= e(t('Previous page')) ?>"><?= icon('chevron-left') ?></a>
                <?php endif; ?>
                <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?>
                    <a class="page-btn <?= $p === $page ? 'active' : '' ?>" href="<?= e(url('/admin/documents', array_merge($queryParams, ['page' => $p]))) ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($page < $pages): ?>
                    <a class="page-btn" href="<?= e(url('/admin/documents', array_merge($queryParams, ['page' => $page + 1]))) ?>" aria-label="<?= e(t('Next page')) ?>"><?= icon('chevron-right') ?></a>
                <?php endif; ?>
            </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
