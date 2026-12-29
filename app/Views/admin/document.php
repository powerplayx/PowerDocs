<?php
$type = (string) $document['type'];
$meta = doc_type_meta($type);
$currency = (string) $document['currency'];
$companyLocation = implode(', ', array_filter([
    $company['city'] ?? '', $company['state'] ?? '', $company['postal_code'] ?? '', $company['country'] ?? '',
], static fn ($v): bool => trim((string) $v) !== ''));
?>
<div class="show-head">
    <div class="show-head-main">
        <a class="breadcrumb" href="<?= url('/admin/documents') ?>"><?= icon('arrow-left') ?> <?= e(t('All company documents')) ?></a>
        <div class="show-title-row">
            <h1><?= e($document['number']) ?></h1>
            <?= type_badge($type) ?>
            <?= status_badge($document) ?>
        </div>
        <p class="show-sub">
            <?= e(t('Company:')) ?> <strong><?= e($company['name']) ?></strong>
            <span class="dot-sep">·</span>
            <?= e(t('Read-only Platform Administrator preview')) ?>
        </p>
    </div>
    <div class="page-actions show-actions">
        <a class="btn btn-primary" href="<?= url('/admin/documents/' . (int) $document['id'] . '/print') ?>" target="_blank" rel="noopener"><?= icon('printer') ?> <?= e(t('Print / PDF')) ?></a>
    </div>
</div>

<div class="notice notice-info">
    <?= icon('shield') ?>
    <div>
        <strong><?= e(t('Read-only Administrator view')) ?></strong>
        <p><?= e(t('This document belongs to :company. Only that company’s team can edit it, record payments, manage share links or delete it.', ['company' => $company['name']])) ?></p>
    </div>
</div>

<div class="show-layout">
    <div class="show-main">
        <?php partial('partials.document-paper', [
            'company' => $company,
            'document' => $document,
            'items' => $items,
        ]); ?>
        <p class="paper-caption"><?= icon('shield') ?> <?= e(t('Cross-company read-only preview · document #:id', ['id' => (int) $document['id']])) ?></p>
    </div>

    <aside class="show-aside">
        <section class="card aside-card">
            <div class="aside-card-head">
                <h2><?= e(t('Company')) ?></h2>
                <span class="badge badge-gray">#<?= (int) $company['id'] ?></span>
            </div>
            <div class="aside-customer">
                <strong><?= e($company['name']) ?></strong>
                <?php if (!empty($company['legal_name']) && $company['legal_name'] !== $company['name']): ?><span><?= e($company['legal_name']) ?></span><?php endif; ?>
                <?php if (!empty($company['email'])): ?><a href="mailto:<?= e($company['email']) ?>"><?= icon('mail') ?> <?= e($company['email']) ?></a><?php endif; ?>
                <?php if (!empty($company['phone'])): ?><span><?= icon('phone') ?> <?= e($company['phone']) ?></span><?php endif; ?>
                <?php if (!empty($company['address']) || $companyLocation !== ''): ?>
                    <span class="aside-address"><?= icon('building') ?> <?= e(trim((string) ($company['address'] ?? '') . (($company['address'] ?? '') !== '' && $companyLocation !== '' ? ', ' : '') . $companyLocation)) ?></span>
                <?php endif; ?>
                <?php if (!empty($company['tax_id'])): ?><span><?= e(t('Tax ID:')) ?> <?= e($company['tax_id']) ?></span><?php endif; ?>
            </div>
        </section>

        <section class="card aside-card">
            <div class="aside-card-head">
                <h2><?= e(t('Document record')) ?></h2>
                <?= type_badge($type) ?>
            </div>
            <dl class="admin-facts">
                <div><dt><?= e(t('Number')) ?></dt><dd><?= e($document['number']) ?></dd></div>
                <div><dt><?= e(t('Status')) ?></dt><dd><?= e(document_display_status($document)['label']) ?></dd></div>
                <div><dt><?= e(t('Issue date')) ?></dt><dd><?= e(format_date($document['issue_date'])) ?></dd></div>
                <?php if (!empty($document['due_date'])): ?>
                    <div><dt><?= e($type === 'quotation' ? t('Valid until') : t('Due date')) ?></dt><dd><?= e(format_date($document['due_date'])) ?></dd></div>
                <?php endif; ?>
                <?php if (!empty($document['reference'])): ?><div><dt><?= e(t('Reference')) ?></dt><dd><?= e($document['reference']) ?></dd></div><?php endif; ?>
                <div><dt><?= e(t('Currency')) ?></dt><dd><?= e($currency) ?></dd></div>
                <div><dt><?= e(t('Subtotal')) ?></dt><dd><?= e(money($document['subtotal'], $currency)) ?></dd></div>
                <div><dt><?= e(t('Tax')) ?></dt><dd><?= e(money($document['tax_total'], $currency)) ?></dd></div>
                <div><dt><?= e(t('Discount')) ?></dt><dd><?= e(money($document['discount'], $currency)) ?></dd></div>
                <div><dt><?= e(t('Total')) ?></dt><dd><?= e(money($document['total'], $currency)) ?></dd></div>
                <?php if ($type === 'invoice'): ?>
                    <div><dt><?= e(t('Amount paid')) ?></dt><dd><?= e(money($document['amount_paid'], $currency)) ?></dd></div>
                    <div><dt><?= e(t('Balance due')) ?></dt><dd><?= e(money(max(0, (float) $document['total'] - (float) $document['amount_paid']), $currency)) ?></dd></div>
                <?php endif; ?>
                <div><dt><?= e(t('Created')) ?></dt><dd><?= e(format_datetime($document['created_at'])) ?></dd></div>
                <div><dt><?= e(t('Created by')) ?></dt><dd><?= e($document['created_by_name'] ?? '—') ?></dd></div>
            </dl>
        </section>

        <?php if ($parent || $children !== []): ?>
        <section class="card aside-card">
            <div class="aside-card-head">
                <h2><?= e(t('Linked documents')) ?></h2>
                <span class="count-pill"><?= ($parent ? 1 : 0) + count($children) ?></span>
            </div>
            <?php if ($parent): ?>
                <span class="linked-label"><?= e(t('Created from')) ?></span>
                <a class="linked-doc" href="<?= url('/admin/documents/' . (int) $parent['id']) ?>">
                    <?= doc_type_icon((string) $parent['type'], 'type-icon-sm') ?>
                    <span class="linked-doc-text">
                        <strong><?= e($parent['number']) ?></strong>
                        <small><?= e(format_date($parent['issue_date'])) ?> · <?= e(money($parent['total'], (string) $parent['currency'])) ?></small>
                    </span>
                    <?= icon('chevron-right', 'linked-chevron') ?>
                </a>
            <?php endif; ?>
            <?php if ($children !== []): ?>
                <?php if ($parent): ?><div class="linked-divider"></div><?php endif; ?>
                <span class="linked-label"><?= e($type === 'quotation' ? t('Converted to') : t('Payments & receipts')) ?></span>
                <div class="linked-list">
                    <?php foreach ($children as $child): ?>
                    <a class="linked-doc" href="<?= url('/admin/documents/' . (int) $child['id']) ?>">
                        <?= doc_type_icon((string) $child['type'], 'type-icon-sm') ?>
                        <span class="linked-doc-text">
                            <strong><?= e($child['number']) ?></strong>
                            <small><?= e(format_date($child['issue_date'])) ?> · <?= e(money($child['total'], (string) $child['currency'])) ?></small>
                        </span>
                        <?= status_badge($child) ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>
    </aside>
</div>
