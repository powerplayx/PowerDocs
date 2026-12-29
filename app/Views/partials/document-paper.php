<?php
$type = (string) $document['type'];
$meta = doc_type_meta($type);
$customerName = (string) ($document['customer_name'] ?? 'Customer');
$companyLocation = implode(', ', array_filter([
    $company['city'] ?? '', $company['state'] ?? '', $company['postal_code'] ?? '', $company['country'] ?? '',
], static fn ($v): bool => trim((string) $v) !== ''));
$customerLocation = implode(', ', array_filter([
    $document['customer_city'] ?? '', $document['customer_state'] ?? '', $document['customer_postal'] ?? '', $document['customer_country'] ?? '',
], static fn ($v): bool => trim((string) $v) !== ''));
$hasLogo = !empty($company['logo_path']) && is_file(BASE_PATH . '/public/' . ltrim((string) $company['logo_path'], '/'));
$balance = max(0.0, (float) $document['total'] - (float) $document['amount_paid']);
$status = document_display_status($document);
$isReceipt = $type === 'receipt';
$isInvoice = $type === 'invoice';
$isQuote = $type === 'quotation';
?>
<article class="doc-paper" aria-label="<?= e($meta['label'] . ' ' . $document['number']) ?>">
    <header class="paper-head">
        <div class="paper-company">
            <?php if ($hasLogo): ?>
                <img class="paper-logo" src="<?= e(asset((string) $company['logo_path'])) ?>" alt="<?= e($company['name']) ?> logo">
            <?php else: ?>
                <span class="paper-monogram"><?= e(initials((string) $company['name'])) ?></span>
            <?php endif; ?>
            <div class="paper-company-copy">
                <h2><?= e($company['name']) ?></h2>
                <?php if (!empty($company['legal_name']) && $company['legal_name'] !== $company['name']): ?>
                    <p class="paper-company-legal"><?= e($company['legal_name']) ?></p>
                <?php endif; ?>
                <div class="paper-company-details">
                    <?php if (!empty($company['address'])): ?><span><?= e($company['address']) ?></span><?php endif; ?>
                    <?php if ($companyLocation !== ''): ?><span><?= e($companyLocation) ?></span><?php endif; ?>
                    <?php if (!empty($company['email'])): ?><span><?= e($company['email']) ?></span><?php endif; ?>
                    <?php if (!empty($company['phone'])): ?><span><?= e($company['phone']) ?></span><?php endif; ?>
                    <?php if (!empty($company['tax_id'])): ?><span><?= e(t('Tax ID: :id', ['id' => $company['tax_id']])) ?></span><?php endif; ?>
                </div>
            </div>
        </div>
        <div class="paper-heading">
            <span class="paper-kicker"><?= e(strtoupper($meta['label'])) ?></span>
            <h1><?= e($document['number']) ?></h1>
            <div class="paper-status"><?= badge($status['label'], $status['tone']) ?></div>
        </div>
    </header>

    <section class="paper-parties">
        <div class="paper-billto">
            <span class="paper-label"><?= e($isReceipt ? t('Received from') : t('Bill to')) ?></span>
            <strong><?= e($customerName) ?></strong>
            <?php if (!empty($document['customer_contact'])): ?><span class="paper-contact"><?= e($document['customer_contact']) ?></span><?php endif; ?>
            <?php if (!empty($document['customer_address'])): ?><span><?= e($document['customer_address']) ?></span><?php endif; ?>
            <?php if ($customerLocation !== ''): ?><span><?= e($customerLocation) ?></span><?php endif; ?>
            <?php if (!empty($document['customer_email'])): ?><span><?= e($document['customer_email']) ?></span><?php endif; ?>
            <?php if (!empty($document['customer_phone'])): ?><span><?= e($document['customer_phone']) ?></span><?php endif; ?>
            <?php if (!empty($document['customer_tax_id'])): ?><span><?= e(t('Tax ID: :id', ['id' => $document['customer_tax_id']])) ?></span><?php endif; ?>
        </div>
        <dl class="paper-facts">
            <div><dt><?= e(t('Issue date')) ?></dt><dd><?= e(format_date($document['issue_date'])) ?></dd></div>
            <?php if ($isInvoice && !empty($document['due_date'])): ?>
                <div><dt><?= e(t('Due date')) ?></dt><dd><?= e(format_date($document['due_date'])) ?></dd></div>
            <?php elseif ($isQuote && !empty($document['due_date'])): ?>
                <div><dt><?= e(t('Valid until')) ?></dt><dd><?= e(format_date($document['due_date'])) ?></dd></div>
            <?php endif; ?>
            <?php if (!empty($document['reference'])): ?>
                <div><dt><?= e(t('Reference')) ?></dt><dd><?= e($document['reference']) ?></dd></div>
            <?php endif; ?>
            <div><dt><?= e(t('Currency')) ?></dt><dd><?= e($document['currency']) ?></dd></div>
            <?php if ($isReceipt && !empty($document['payment_method'])): ?>
                <div><dt><?= e(t('Payment method')) ?></dt><dd><?= e(payment_method_label($document['payment_method'])) ?></dd></div>
            <?php endif; ?>
            <?php if ($isReceipt && !empty($document['payment_reference'])): ?>
                <div><dt><?= e(t('Payment ref.')) ?></dt><dd><?= e($document['payment_reference']) ?></dd></div>
            <?php endif; ?>
        </dl>
    </section>

    <div class="paper-table-wrap">
        <table class="paper-items">
            <thead>
                <tr>
                    <th class="col-desc"><?= e(t('Description')) ?></th>
                    <th class="num"><?= e(t('Qty')) ?></th>
                    <th class="num"><?= e(t('Unit price')) ?></th>
                    <th class="num"><?= e(t('Tax')) ?></th>
                    <th class="num"><?= e(t('Amount')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td class="col-desc"><?= nl2br(e((string) $item['description'])) ?></td>
                    <td class="num"><?= e(rtrim(rtrim(number_format((float) $item['quantity'], 3, '.', ''), '0'), '.')) ?></td>
                    <td class="num"><?= e(money($item['unit_price'], (string) $document['currency'])) ?></td>
                    <td class="num"><?= e(rtrim(rtrim(number_format((float) $item['tax_rate'], 2, '.', ''), '0'), '.')) ?>%</td>
                    <td class="num"><?= e(money($item['line_total'], (string) $document['currency'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?>
                <tr><td colspan="5" class="paper-empty"><?= e(t('No line items have been added.')) ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <section class="paper-summary">
        <div class="paper-notes">
            <?php if (!empty($document['notes'])): ?>
                <div class="paper-note-block">
                    <span class="paper-label"><?= e(t('Notes')) ?></span>
                    <p><?= nl2br(e((string) $document['notes'])) ?></p>
                </div>
            <?php endif; ?>
            <?php if (!empty($document['terms'])): ?>
                <div class="paper-note-block">
                    <span class="paper-label"><?= e(t('Terms & conditions')) ?></span>
                    <p><?= nl2br(e((string) $document['terms'])) ?></p>
                </div>
            <?php endif; ?>
            <?php if ($isInvoice && !empty($company['bank_details'])): ?>
                <div class="paper-note-block">
                    <span class="paper-label"><?= e(t('Payment details')) ?></span>
                    <p><?= nl2br(e((string) $company['bank_details'])) ?></p>
                </div>
            <?php endif; ?>
        </div>
        <div class="paper-totals">
            <div class="paper-total-row"><span><?= e(t('Subtotal')) ?></span><span><?= e(money($document['subtotal'], (string) $document['currency'])) ?></span></div>
            <?php if ((float) $document['discount'] > 0): ?>
                <div class="paper-total-row"><span><?= e(t('Discount')) ?></span><span>−<?= e(money($document['discount'], (string) $document['currency'])) ?></span></div>
            <?php endif; ?>
            <div class="paper-total-row"><span><?= e(t('Tax')) ?></span><span><?= e(money($document['tax_total'], (string) $document['currency'])) ?></span></div>
            <div class="paper-total-row paper-grand"><span><?= e($isReceipt ? t('Amount received') : t('Total')) ?></span><span><?= e(money($document['total'], (string) $document['currency'])) ?></span></div>
            <?php if ($isInvoice && ((float) $document['amount_paid'] > 0.004 || (float) $document['amount_paid'] >= (float) $document['total'] - 0.004)): ?>
                <div class="paper-total-row paper-paid-row"><span><?= e(t('Amount paid')) ?></span><span>−<?= e(money($document['amount_paid'], (string) $document['currency'])) ?></span></div>
                <div class="paper-total-row paper-balance"><span><?= e(t('Balance due')) ?></span><span><?= e(money($balance, (string) $document['currency'])) ?></span></div>
            <?php endif; ?>
            <?php if ($isReceipt && $status['raw'] !== 'void'): ?>
                <div class="paper-paid-note"><?= icon('check-circle') ?> <?= e(t('Payment received in full')) ?></div>
            <?php endif; ?>
        </div>
    </section>

    <footer class="paper-footer">
        <?php if (!empty($company['document_footer'])): ?>
            <p><?= nl2br(e((string) $company['document_footer'])) ?></p>
        <?php endif; ?>
        <div class="paper-footer-meta">
            <span><?= e($company['name']) ?></span>
            <?php if (!empty($company['website'])): ?><span><?= e($company['website']) ?></span><?php endif; ?>
            <span><?= e(t('Thank you for your business.')) ?></span>
        </div>
    </footer>
</article>
