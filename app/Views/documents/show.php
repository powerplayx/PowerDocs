<?php
$type = (string) $document['type'];
$meta = doc_type_meta($type);
$currency = (string) $document['currency'];
$symbol = currency_symbol($currency);
$isInvoice = $type === 'invoice';
$isQuote = $type === 'quotation';
$isReceipt = $type === 'receipt';
$total = (float) $document['total'];
$paid = (float) $document['amount_paid'];
$balance = (float) $balance;
$paidPercent = $total > 0 ? min(100, max(0, (int) round(($paid / $total) * 100))) : 0;
$token = (string) ($document['public_token'] ?? '');
$shareUrl = $token !== '' ? absolute_url('/share/' . $token) : '';
$canWrite = (bool) ($canWrite ?? can_write_company());
$linkedInvoice = null;
if ($isQuote) {
    foreach ($children as $child) {
        if ($child['type'] === 'invoice') {
            $linkedInvoice = $child;
            break;
        }
    }
}
?>
<div class="show-head">
    <div class="show-head-main">
        <a class="breadcrumb" href="<?= url('/documents') ?>"><?= icon('arrow-left') ?> <?= e(t('Back to documents')) ?></a>
        <div class="show-title-row">
            <h1><?= e($document['number']) ?></h1>
            <?= type_badge($type) ?>
            <?= status_badge($document) ?>
        </div>
        <p class="show-sub">
            <?= e(t('Created :date by :name', ['date' => format_date($document['created_at']), 'name' => $document['created_by_name'] ?? t('a team member')])) ?>
            <span class="dot-sep">·</span>
            <?= e(t('Last updated :date', ['date' => format_datetime($document['updated_at'])])) ?>
        </p>
    </div>
    <div class="page-actions show-actions">
        <?php if ($canConvert): ?>
            <form method="post" action="<?= url('/documents/' . (int) $document['id'] . '/convert') ?>" class="inline-form" data-confirm="<?= e(t('Convert this quotation into a new invoice? The customer and all line items will be copied, and this quotation will be marked as accepted.')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary"><?= icon('arrow-right') ?> <?= e(t('Convert to invoice')) ?></button>
            </form>
        <?php elseif ($isQuote && $linkedInvoice): ?>
            <a class="btn btn-primary" href="<?= url('/documents/' . (int) $linkedInvoice['id']) ?>"><?= icon('file') ?> <?= e(t('View invoice')) ?> <?= icon('arrow-right') ?></a>
        <?php elseif ($canPay): ?>
            <button type="button" class="btn btn-primary" data-open-payment><?= icon('banknote') ?> <?= e(t('Record payment')) ?></button>
        <?php endif; ?>
        <a class="btn btn-white" href="<?= url('/documents/' . (int) $document['id'] . '/print') ?>" target="_blank" rel="noopener"><?= icon('printer') ?> <?= e(t('Print / PDF')) ?></a>
        <?php if ($canEdit): ?>
            <a class="btn btn-white" href="<?= url('/documents/' . (int) $document['id'] . '/edit') ?>"><?= icon('edit') ?> <?= e(t('Edit')) ?></a>
        <?php endif; ?>
    </div>
</div>

<div class="show-layout">
    <div class="show-main">
        <?php partial('partials.document-paper', [
            'company' => $company,
            'document' => $document,
            'items' => $items,
        ]); ?>
        <p class="paper-caption"><?= icon('eye') ?> <?= e(t('This is how the document appears when printed or shared.')) ?></p>
    </div>

    <aside class="show-aside">
        <?php if ($isInvoice): ?>
        <section class="card aside-card balance-card">
            <div class="aside-card-head">
                <h2><?= e(t('Payment status')) ?></h2>
                <?= status_badge($document) ?>
            </div>
            <div class="balance-figure">
                <span><?= e(t('Balance due')) ?></span>
                <strong><?= e(money($balance, $currency)) ?></strong>
            </div>
            <div class="balance-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $paidPercent ?>" aria-label="<?= e(t('Invoice paid percentage')) ?>">
                <span style="width: <?= $paidPercent ?>%"></span>
            </div>
            <div class="balance-split">
                <span><?= e(t('Paid :amount', ['amount' => money($paid, $currency)])) ?></span>
                <span><?= e(t('Total :amount', ['amount' => money($total, $currency)])) ?></span>
            </div>
            <?php if ($canPay): ?>
                <button type="button" class="btn btn-primary btn-block" data-open-payment><?= icon('banknote') ?> <?= e(t('Record payment')) ?></button>
                <p class="aside-hint"><?= e(t('A numbered receipt is created automatically and linked to this invoice.')) ?></p>
            <?php elseif ($document['status'] === 'draft' && $canEdit): ?>
                <div class="aside-note aside-note-info"><?= icon('sparkles') ?><p><?= e(t('This invoice is still a draft. Change its status to Sent to start recording payments.')) ?></p></div>
                <a class="btn btn-white btn-block" href="<?= url('/documents/' . (int) $document['id'] . '/edit') ?>"><?= icon('edit') ?> <?= e(t('Edit invoice')) ?></a>
            <?php elseif ($document['status'] === 'paid'): ?>
                <div class="aside-note aside-note-success"><?= icon('check-circle') ?><p><?= e(t('This invoice is fully paid. Every payment has a linked receipt.')) ?></p></div>
            <?php elseif ($document['status'] === 'void'): ?>
                <div class="aside-note"><?= icon('x') ?><p><?= e(t('This invoice was voided, so no further payments can be recorded.')) ?></p></div>
            <?php elseif (!$canWrite): ?>
                <div class="aside-note"><?= icon('eye') ?><p><?= e(t('You have read-only access. Payments can be recorded by an Officer, Administrator or the Company Registered account.')) ?></p></div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <section class="card aside-card">
            <div class="aside-card-head">
                <h2><?= e(t('Customer')) ?></h2>
                <span class="customer-dot tone-<?= (int) (((int) ($document['customer_id'] ?? 0)) % 5) ?>"><?= e(initials((string) ($document['customer_name'] ?? t('Customer')))) ?></span>
            </div>
            <div class="aside-customer">
                <strong><?= e($document['customer_name'] ?? t('Deleted customer')) ?></strong>
                <?php if (!empty($document['customer_contact'])): ?><span><?= e($document['customer_contact']) ?></span><?php endif; ?>
                <?php if (!empty($document['customer_email'])): ?><a href="mailto:<?= e($document['customer_email']) ?>"><?= icon('mail') ?> <?= e($document['customer_email']) ?></a><?php endif; ?>
                <?php if (!empty($document['customer_phone'])): ?><a href="tel:<?= e($document['customer_phone']) ?>"><?= icon('phone') ?> <?= e($document['customer_phone']) ?></a><?php endif; ?>
                <?php if (!empty($document['customer_address'])): ?><span class="aside-address"><?= icon('building') ?> <?= e($document['customer_address']) ?></span><?php endif; ?>
            </div>
            <?php if (!empty($document['customer_id'])): ?>
            <a class="aside-link" href="<?= url('/documents', ['customer_id' => (int) $document['customer_id']]) ?>"><?= e(t('View all documents for this customer')) ?> <?= icon('arrow-right') ?></a>
            <?php if ($canWrite): ?>
            <a class="aside-link" href="<?= url('/customers/' . (int) $document['customer_id'] . '/edit') ?>"><?= e(t('Edit customer details')) ?> <?= icon('arrow-right') ?></a>
            <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="card aside-card">
            <div class="aside-card-head">
                <h2><?= e(t('Linked documents')) ?></h2>
                <?php if ($parent || $children !== []): ?><span class="count-pill"><?= ($parent ? 1 : 0) + count($children) ?></span><?php endif; ?>
            </div>
            <?php if ($parent): ?>
                <span class="linked-label"><?= e(t('Created from')) ?></span>
                <a class="linked-doc" href="<?= url('/documents/' . (int) $parent['id']) ?>">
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
                <span class="linked-label"><?= e($isQuote ? t('Converted to') : t('Payments & receipts')) ?></span>
                <div class="linked-list">
                    <?php foreach ($children as $child): ?>
                    <a class="linked-doc" href="<?= url('/documents/' . (int) $child['id']) ?>">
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
            <?php if (!$parent && $children === []): ?>
                <p class="aside-muted"><?= e($isQuote ? t('No invoice has been created from this quotation yet.') : ($isInvoice ? t('Payments recorded against this invoice will appear here as receipts.') : t('This receipt is not linked to an invoice.'))) ?></p>
            <?php endif; ?>
        </section>

        <section class="card aside-card share-card">
            <div class="aside-card-head">
                <h2><?= e(t('Public share link')) ?></h2>
                <?php if ($token !== ''): ?><span class="badge badge-green"><?= e(t('Active')) ?></span><?php endif; ?>
            </div>
            <?php if (!$canWrite): ?>
                <p class="aside-muted"><?= e(t('Your Read-only user role can view and print this document. Public links are managed by an Officer, Administrator or the Company Registered account.')) ?></p>
            <?php elseif ($token !== ''): ?>
                <p class="aside-muted"><?= e(t('Anyone with this link can view and print this document — no sign-in needed.')) ?></p>
                <div class="share-link-row">
                    <input type="text" readonly value="<?= e($shareUrl) ?>" data-share-input aria-label="<?= e(t('Public share link')) ?>">
                    <button type="button" class="btn btn-white btn-sm" data-copy data-copy-value="<?= e($shareUrl) ?>" data-label-copied="<?= e(t('Copied')) ?>" data-toast-copied="<?= e(t('Share link copied to clipboard.')) ?>" data-toast-failed="<?= e(t('Could not copy automatically. The link is selected — press Ctrl+C to copy it.')) ?>"><?= icon('copy') ?><span><?= e(t('Copy')) ?></span></button>
                </div>
                <div class="share-actions">
                    <form method="post" action="<?= url('/documents/' . (int) $document['id'] . '/share') ?>" data-confirm="<?= e(t('Generate a new public link? The previous link will stop working immediately.')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="rotate" value="1">
                        <button type="submit" class="btn btn-ghost btn-sm"><?= icon('refresh') ?> <?= e(t('Regenerate')) ?></button>
                    </form>
                    <form method="post" action="<?= url('/documents/' . (int) $document['id'] . '/share/revoke') ?>" data-confirm="<?= e(t('Revoke the public link? Anyone using it will lose access immediately.')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-ghost btn-sm text-danger"><?= icon('trash') ?> <?= e(t('Revoke')) ?></button>
                    </form>
                </div>
            <?php else: ?>
                <p class="aside-muted"><?= e(t('Create a read-only link to share this document with your customer.')) ?></p>
                <form method="post" action="<?= url('/documents/' . (int) $document['id'] . '/share') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-white btn-block"><?= icon('link') ?> <?= e(t('Create public link')) ?></button>
                </form>
            <?php endif; ?>
        </section>

        <?php if ($canDelete): ?>
        <div class="danger-zone">
            <form method="post" action="<?= url('/documents/' . (int) $document['id'] . '/delete') ?>" data-confirm="<?= e(t('Delete :number? This cannot be undone.', ['number' => $document['number']])) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-ghost btn-sm text-danger"><?= icon('trash') ?> <?= e(t('Delete document')) ?></button>
            </form>
        </div>
        <?php endif; ?>
    </aside>
</div>

<?php if ($isInvoice && $canPay): ?>
<dialog class="modal" data-payment-dialog aria-labelledby="payment-dialog-title">
    <form method="post" action="<?= url('/documents/' . (int) $document['id'] . '/payment') ?>" class="modal-card" novalidate>
        <?= csrf_field() ?>
        <div class="modal-head">
            <div>
                <span class="eyebrow"><?= icon('banknote') ?> <?= e(t('Payment')) ?></span>
                <h2 id="payment-dialog-title"><?= e(t('Record a payment')) ?></h2>
            </div>
            <button type="button" class="icon-btn icon-btn-quiet" data-close-dialog aria-label="<?= e(t('Close payment dialog')) ?>"><?= icon('x') ?></button>
        </div>
        <div class="modal-body">
            <p class="modal-lead"><?= e(t('Recording a payment for :number. A receipt will be issued automatically and linked to this invoice.', ['number' => $document['number']])) ?></p>

            <div class="payment-balance">
                <div><small><?= e(t('Invoice total')) ?></small><strong><?= e(money($total, $currency)) ?></strong></div>
                <div><small><?= e(t('Already paid')) ?></small><strong><?= e(money($paid, $currency)) ?></strong></div>
                <div class="highlight"><small><?= e(t('Balance due')) ?></small><strong><?= e(money($balance, $currency)) ?></strong></div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="payment_amount"><?= e(t('Amount received')) ?> <span class="req">*</span></label>
                    <div class="input-prefix">
                        <span><?= e($symbol) ?></span>
                        <input id="payment_amount" name="amount" type="number" value="<?= e(number_format($balance, 2, '.', '')) ?>" min="0.01" max="<?= e(number_format($balance, 2, '.', '')) ?>" step="0.01" required data-payment-amount>
                    </div>
                </div>
                <div class="field">
                    <label for="payment_date"><?= e(t('Payment date')) ?> <span class="req">*</span></label>
                    <input id="payment_date" name="payment_date" type="date" value="<?= e(today()) ?>" min="<?= e((string) $document['issue_date']) ?>" required>
                </div>
                <div class="field">
                    <label for="payment_method"><?= e(t('Payment method')) ?></label>
                    <div class="select-wrap">
                        <select id="payment_method" name="payment_method">
                            <?php foreach (payment_method_slugs() as $slug): ?>
                                <option value="<?= e($slug) ?>" <?= $slug === 'bank_transfer' ? 'selected' : '' ?>><?= e(payment_method_label($slug)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= icon('chevron-down') ?>
                    </div>
                </div>
                <div class="field">
                    <label for="payment_reference"><?= e(t('Payment reference')) ?></label>
                    <input id="payment_reference" name="payment_reference" type="text" maxlength="120" placeholder="<?= e(t('Transaction or cheque no.')) ?>">
                </div>
                <div class="field field-span-2">
                    <label for="payment_notes"><?= e(t('Note for the receipt')) ?></label>
                    <textarea id="payment_notes" name="notes" rows="2" maxlength="1000" placeholder="<?= e(t('Optional — defaults to “Payment received against :number.”', ['number' => $document['number']])) ?>"></textarea>
                </div>
            </div>
            <p class="modal-hint"><?= icon('sparkles') ?> <?= e(t('Partial payments are welcome. The invoice stays Partially paid until the full balance is received.')) ?></p>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-white" data-close-dialog><?= e(t('Cancel')) ?></button>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> <?= e(t('Record payment & issue receipt')) ?></button>
        </div>
    </form>
</dialog>
<?php endif; ?>
