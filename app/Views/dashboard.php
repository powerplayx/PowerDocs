<?php
$user = auth_user();
$currency = (string) $company['currency'];
$outstanding = (float) ($invoiceStats['outstanding'] ?? 0);
$overdueAmount = (float) ($invoiceStats['overdue_amount'] ?? 0);
$unpaidCount = (int) ($invoiceStats['unpaid_count'] ?? 0);
$overdueCount = (int) ($invoiceStats['overdue_count'] ?? 0);
$openQuotes = (int) ($quoteStats['open_count'] ?? 0);
$openQuoteValue = (float) ($quoteStats['open_value'] ?? 0);
$canWrite = can_write_company();
$currentMonthName = localized_month((int) date('n'), false);
?>
<div class="page-head">
    <div>
        <span class="eyebrow"><?= icon('sparkles') ?> <?= e(t('Overview')) ?></span>
        <h1><?= e(greeting()) ?>, <?= e(first_name((string) $user['full_name'])) ?></h1>
        <p><?= e(t('Here’s what’s happening at :company today.', ['company' => $company['name']])) ?></p>
    </div>
    <div class="page-actions">
        <?php if ($canWrite): ?>
        <a class="btn btn-white" href="<?= url('/customers/create') ?>"><?= icon('user-plus') ?> <?= e(t('Add customer')) ?></a>
        <a class="btn btn-primary" href="<?= url('/documents/create', ['type' => 'invoice']) ?>"><?= icon('plus') ?> <?= e(t('New invoice')) ?></a>
        <?php else: ?>
        <span class="role-chip"><?= icon('eye') ?> <?= e(t('Read-only access')) ?></span>
        <?php endif; ?>
    </div>
</div>

<div class="kpi-grid">
    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon tone-blue"><?= icon('banknote') ?></span>
            <span class="kpi-label"><?= e(t('Outstanding')) ?></span>
        </div>
        <strong class="kpi-value" title="<?= e(money($outstanding, $currency)) ?>"><?= e(money_compact($outstanding, $currency)) ?></strong>
        <div class="kpi-meta">
            <?php if ($overdueCount > 0): ?>
                <span class="kpi-danger"><?= icon('alert') ?> <?= e(money_compact($overdueAmount, $currency)) ?> <?= e(t('overdue')) ?></span>
                <span><?= e(tn(':count unpaid invoice', ':count unpaid invoices', $unpaidCount)) ?></span>
            <?php elseif ($unpaidCount > 0): ?>
                <span><?= e(tn(':count unpaid invoice', ':count unpaid invoices', $unpaidCount)) ?> · <?= e(t('nothing overdue')) ?></span>
            <?php else: ?>
                <span><?= e(t('No unpaid invoices')) ?></span>
            <?php endif; ?>
        </div>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon tone-green"><?= icon('trending') ?></span>
            <span class="kpi-label"><?= e(t('Received this month')) ?></span>
        </div>
        <strong class="kpi-value" title="<?= e(money($receivedThisMonth, $currency)) ?>"><?= e(money_compact($receivedThisMonth, $currency)) ?></strong>
        <div class="kpi-meta">
            <span><?= e(tn(':count receipt issued in :month', ':count receipts issued in :month', $receiptsThisMonth, ['month' => $currentMonthName])) ?></span>
        </div>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon tone-violet"><?= icon('edit') ?></span>
            <span class="kpi-label"><?= e(t('Open quotations')) ?></span>
        </div>
        <strong class="kpi-value" title="<?= e(money($openQuoteValue, $currency)) ?>"><?= e(money_compact($openQuoteValue, $currency)) ?></strong>
        <div class="kpi-meta">
            <span><?= e(tn(':count quotation in progress', ':count quotations in progress', $openQuotes)) ?></span>
        </div>
    </article>

    <article class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon tone-amber"><?= icon('users') ?></span>
            <span class="kpi-label"><?= e(t('Customers')) ?></span>
        </div>
        <strong class="kpi-value"><?= number_format($customerCount) ?></strong>
        <div class="kpi-meta">
            <span><?= e(tn(':count document in this company', ':count documents in this company', $documentCount)) ?></span>
        </div>
    </article>
</div>

<div class="dash-grid">
    <section class="card chart-card">
        <div class="card-head">
            <div>
                <h2><?= e(t('Invoiced over time')) ?></h2>
                <p><?= e(t('Sent and paid invoices · last 6 months')) ?></p>
            </div>
            <span class="card-chip"><?= e(money($chartTotal, $currency)) ?> <small><?= e(t('total')) ?></small></span>
        </div>
        <?php if ($chartTotal <= 0): ?>
            <div class="chart-empty">
                <span class="empty-icon tone-blue"><?= icon('trending') ?></span>
                <strong><?= e(t('Your first chart starts with a sent invoice')) ?></strong>
                <p><?= e(t('Create an invoice and mark it as sent. It will show up here.')) ?></p>
                <?php if ($canWrite): ?>
                <a class="btn btn-primary btn-sm" href="<?= url('/documents/create', ['type' => 'invoice']) ?>"><?= icon('plus') ?> <?= e(t('New invoice')) ?></a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="chart" role="img" aria-label="<?= e(t('Invoiced totals for the last six months, totalling :total', ['total' => money($chartTotal, $currency)])) ?>">
                <?php foreach ($months as $month): ?>
                <div class="chart-col">
                    <div class="chart-value"><?= $month['total'] > 0 ? e(money_compact($month['total'], $currency)) : '' ?></div>
                    <div class="chart-track">
                        <div class="chart-bar" style="height: <?= (int) $month['height'] ?>%" title="<?= e($month['full'] . ': ' . money($month['total'], $currency)) ?>"></div>
                    </div>
                    <span class="chart-month"><?= e($month['label']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="card outstanding-card">
        <div class="card-head">
            <div>
                <h2><?= e(t('Awaiting payment')) ?></h2>
                <p><?= e(t('Unpaid and partially paid invoices')) ?></p>
            </div>
            <a class="text-link" href="<?= url('/documents', ['type' => 'invoice']) ?>"><?= e(t('View all')) ?> <?= icon('arrow-right') ?></a>
        </div>
        <?php if (empty($outstandingInvoices)): ?>
            <div class="mini-empty">
                <span class="empty-icon tone-green"><?= icon('check-circle') ?></span>
                <strong><?= e(t('All caught up')) ?></strong>
                <p><?= e(t('There are no outstanding invoices for :company.', ['company' => $company['name']])) ?></p>
            </div>
        <?php else: ?>
            <div class="outstanding-list">
                <?php foreach ($outstandingInvoices as $invoice): ?>
                    <?php
                    $display = document_display_status($invoice);
                    $isOverdue = $display['raw'] === 'overdue';
                    $dueBalance = max(0.0, (float) $invoice['total'] - (float) $invoice['amount_paid']);
                    ?>
                    <a class="outstanding-row" href="<?= url('/documents/' . (int) $invoice['id']) ?>">
                        <span class="customer-dot"><?= e(initials((string) ($invoice['customer_name'] ?? t('Customer')))) ?></span>
                        <span class="outstanding-info">
                            <strong><?= e($invoice['customer_name'] ?? t('Customer')) ?></strong>
                            <small>
                                <?= e($invoice['number']) ?>
                                <?php if (!empty($invoice['due_date'])): ?>
                                    · <span class="<?= $isOverdue ? 'text-danger' : '' ?>"><?= $isOverdue ? e(t('Overdue since :date', ['date' => format_date($invoice['due_date'])])) : e(t('Due :date', ['date' => format_date($invoice['due_date'])])) ?></span>
                                <?php endif; ?>
                            </small>
                        </span>
                        <span class="outstanding-amount">
                            <strong><?= e(money($dueBalance, (string) $invoice['currency'])) ?></strong>
                            <small><?= e($display['label']) ?></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="dash-grid dash-grid-lower">
    <section class="card recent-card">
        <div class="card-head">
            <div>
                <h2><?= e(t('Recent documents')) ?></h2>
                <p><?= e(t('The latest activity in this workspace')) ?></p>
            </div>
            <a class="text-link" href="<?= url('/documents') ?>"><?= e(t('All documents')) ?> <?= icon('arrow-right') ?></a>
        </div>
        <?php if (empty($recentDocuments)): ?>
            <div class="mini-empty">
                <span class="empty-icon tone-violet"><?= icon('file') ?></span>
                <strong><?= e(t('No documents yet')) ?></strong>
                <p><?= e(t('Create your first quotation, invoice or receipt to get started.')) ?></p>
                <?php if ($canWrite): ?>
                <div class="mini-empty-actions">
                    <a class="btn btn-primary btn-sm" href="<?= url('/documents/create', ['type' => 'invoice']) ?>"><?= icon('plus') ?> <?= e(t('New invoice')) ?></a>
                    <a class="btn btn-white btn-sm" href="<?= url('/documents/create', ['type' => 'quotation']) ?>"><?= e(t('New quotation')) ?></a>
                </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table compact">
                    <thead>
                        <tr>
                            <th><?= e(t('Document')) ?></th>
                            <th><?= e(t('Customer')) ?></th>
                            <th><?= e(t('Date')) ?></th>
                            <th><?= e(t('Status')) ?></th>
                            <th class="text-right"><?= e(t('Total')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentDocuments as $doc): ?>
                        <tr>
                            <td>
                                <a class="doc-cell" href="<?= url('/documents/' . (int) $doc['id']) ?>">
                                    <?= doc_type_icon((string) $doc['type'], 'type-icon-sm') ?>
                                    <span><strong><?= e($doc['number']) ?></strong><small><?= e(doc_type_meta((string) $doc['type'])['label']) ?></small></span>
                                </a>
                            </td>
                            <td><?= e($doc['customer_name'] ?? '—') ?></td>
                            <td class="nowrap"><?= e(format_date($doc['issue_date'])) ?></td>
                            <td><?= status_badge($doc) ?></td>
                            <td class="text-right"><strong class="money-strong"><?= e(money($doc['total'], (string) $doc['currency'])) ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card quick-card">
        <div class="card-head">
            <div>
                <h2><?= e($canWrite ? t('Quick actions') : t('Read-only access')) ?></h2>
                <p><?= e($canWrite ? t('Start something new') : t('Browse without changing company data')) ?></p>
            </div>
        </div>
        <?php if ($canWrite): ?>
        <div class="quick-list">
            <a class="quick-action" href="<?= url('/documents/create', ['type' => 'quotation']) ?>">
                <span class="type-icon tone-violet"><?= icon('edit') ?></span>
                <span><strong><?= e(t('New quotation')) ?></strong><small><?= e(t('Price a project or proposal')) ?></small></span>
                <?= icon('chevron-right', 'quick-chevron') ?>
            </a>
            <a class="quick-action" href="<?= url('/documents/create', ['type' => 'invoice']) ?>">
                <span class="type-icon tone-blue"><?= icon('file') ?></span>
                <span><strong><?= e(t('New invoice')) ?></strong><small><?= e(t('Bill a customer for your work')) ?></small></span>
                <?= icon('chevron-right', 'quick-chevron') ?>
            </a>
            <a class="quick-action" href="<?= url('/documents/create', ['type' => 'receipt']) ?>">
                <span class="type-icon tone-green"><?= icon('receipt') ?></span>
                <span><strong><?= e(t('New receipt')) ?></strong><small><?= e(t('Record a payment you received')) ?></small></span>
                <?= icon('chevron-right', 'quick-chevron') ?>
            </a>
            <a class="quick-action" href="<?= url('/customers/create') ?>">
                <span class="type-icon tone-amber"><?= icon('user-plus') ?></span>
                <span><strong><?= e(t('Add customer')) ?></strong><small><?= e(t('Save billing details for next time')) ?></small></span>
                <?= icon('chevron-right', 'quick-chevron') ?>
            </a>
        </div>
        <div class="quick-tip">
            <?= icon('sparkles') ?>
            <p><?= e(t('Document numbers are generated automatically for each company and year — no duplicates, no gaps.')) ?></p>
        </div>
        <?php else: ?>
        <div class="readonly-panel">
            <?= icon('eye') ?>
            <div>
                <strong><?= e(t('View-only workspace')) ?></strong>
                <p><?= e(t('Your Read-only user role can browse documents, customers and reports. Ask the Company Registered account or an Administrator if you need write access.')) ?></p>
            </div>
        </div>
        <div class="quick-list">
            <a class="quick-action" href="<?= url('/documents') ?>">
                <span class="type-icon tone-blue"><?= icon('layers') ?></span>
                <span><strong><?= e(t('Browse documents')) ?></strong><small><?= e(t('Quotations, invoices and receipts')) ?></small></span>
                <?= icon('chevron-right', 'quick-chevron') ?>
            </a>
            <a class="quick-action" href="<?= url('/customers') ?>">
                <span class="type-icon tone-amber"><?= icon('users') ?></span>
                <span><strong><?= e(t('View customers')) ?></strong><small><?= e(t('Contacts, documents and balances')) ?></small></span>
                <?= icon('chevron-right', 'quick-chevron') ?>
            </a>
        </div>
        <?php endif; ?>
    </section>
</div>
