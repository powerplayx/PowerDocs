<?php
$type = (string) $document['type'];
$meta = doc_type_meta($type);
$typeLabel = $meta['label'];
$currency = (string) $company['currency'];
$symbol = currency_symbol($currency);
$newLabel = match ($type) {
    'quotation' => t('New quotation'),
    'receipt' => t('New receipt'),
    default => t('New invoice'),
};
$heading = $isEdit ? t('Edit :number', ['number' => $document['number']]) : $newLabel;
$backUrl = $isEdit ? url('/documents/' . (int) $document['id']) : url('/documents');
$backLabel = $isEdit ? t('Back to document') : t('Back to documents');
$selectedCustomer = (string) old('customer_id', (string) ($document['customer_id'] ?? ''));
$selectedStatus = (string) old('status', (string) $document['status']);
$statuses = document_statuses($type);
if (!isset($statuses[$selectedStatus])) {
    $selectedStatus = (string) array_key_first($statuses);
}
$prefix = strtoupper((string) ($company[$type . '_prefix'] ?? ''));
if ($prefix === '') {
    $prefix = strtoupper(substr($type, 0, 3));
}
$exampleNumber = $prefix . '-' . date('Y') . '-0001';

$initialSubtotal = 0.0;
$initialTax = 0.0;
foreach ($items as $item) {
    $line = round((float) ($item['quantity'] ?? 0) * (float) ($item['unit_price'] ?? 0), 2);
    $initialSubtotal += $line;
    $initialTax += round($line * (float) ($item['tax_rate'] ?? $company['default_tax_rate'] ?? 0) / 100, 2);
}
$initialSubtotal = round($initialSubtotal, 2);
$initialTax = round($initialTax, 2);
$initialDiscount = max(0.0, (float) old('discount', (string) ($document['discount'] ?? '0')));
$initialTotal = round($initialSubtotal + $initialTax - $initialDiscount, 2);
$defaultTax = (float) ($company['default_tax_rate'] ?? 0);
?>
<div class="page-head">
    <div>
        <a class="breadcrumb" href="<?= e($backUrl) ?>"><?= icon('arrow-left') ?> <?= e($backLabel) ?></a>
        <div class="show-title-row">
            <h1><?= e($heading) ?></h1>
            <?= type_badge($type) ?>
        </div>
        <p><?= e($isEdit ? t('Update the details below. Changes are recalculated and saved instantly.') : t('Fill in the details, add your line items and save. You can print or share it right after.')) ?></p>
    </div>
</div>

<?php if (!$isEdit): ?>
<div class="doc-type-tabs" aria-label="<?= e(t('Document type')) ?>">
    <?php foreach (['quotation', 'invoice', 'receipt'] as $tabType): ?>
        <?php $tabMeta = doc_type_meta($tabType); $tabIcon = ['quotation' => 'edit', 'invoice' => 'file', 'receipt' => 'receipt'][$tabType]; ?>
        <a class="doc-type-tab <?= $type === $tabType ? 'active' : '' ?>" href="<?= url('/documents/create', ['type' => $tabType]) ?>">
            <span class="type-icon tone-<?= e($tabMeta['tone']) ?>"><?= icon($tabIcon) ?></span>
            <span><strong><?= e($tabMeta['label']) ?></strong><small><?= e($tabType === 'quotation' ? t('Price a project or proposal') : ($tabType === 'invoice' ? t('Bill a customer for your work') : t('Confirm a payment received'))) ?></small></span>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty(view_errors())): ?>
<div class="form-alert form-alert-error" role="alert">
    <?= icon('alert') ?>
    <div>
        <strong><?= e(t('Please fix the following before saving:')) ?></strong>
        <ul class="alert-list">
            <?php foreach (view_errors() as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<?php if (empty($customers)): ?>
<div class="notice notice-warning">
    <?= icon('users') ?>
    <div>
        <strong><?= e(t('Add a customer first')) ?></strong>
        <p><?= e(t('Every document needs a customer.')) ?> <a class="text-link" href="<?= url('/customers/create') ?>" target="_blank" rel="noopener"><?= e(t('Create a customer in a new tab')) ?></a><?= e(t(', then come back and refresh this page.')) ?></p>
    </div>
</div>
<?php endif; ?>

<form method="post" action="<?= e($formAction) ?>" class="doc-form" data-doc-form data-currency="<?= e($currency) ?>" data-currency-symbol="<?= e($symbol) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="<?= e($type) ?>">

    <div class="doc-form-layout">
        <div class="doc-form-main">
            <section class="card form-section">
                <div class="form-section-head">
                    <span class="form-section-icon tone-indigo"><?= icon('file') ?></span>
                    <div>
                        <h2><?= e(t('Document details')) ?></h2>
                        <p><?= e(t('Who it’s for, when it’s dated and how it should be labelled.')) ?></p>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="field field-span-2">
                        <div class="label-row">
                            <label for="customer_id"><?= e(t('Customer')) ?> <span class="req">*</span></label>
                            <a class="mini-link" href="<?= url('/customers/create') ?>" target="_blank" rel="noopener"><?= icon('plus') ?> <?= e(t('New customer')) ?></a>
                        </div>
                        <div class="select-wrap">
                            <select id="customer_id" name="customer_id" required class="<?= has_error('customer_id') ? 'is-invalid' : '' ?>" <?= empty($customers) ? 'disabled' : '' ?>>
                                <option value=""><?= e(t('Select a customer…')) ?></option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?= (int) $customer['id'] ?>" <?= $selectedCustomer === (string) $customer['id'] ? 'selected' : '' ?>>
                                        <?= e($customer['name']) ?><?= !empty($customer['email']) ? ' — ' . e($customer['email']) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?= icon('chevron-down') ?>
                        </div>
                        <?php if (has_error('customer_id')): ?><p class="field-error"><?= e(field_error('customer_id')) ?></p><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="issue_date"><?= e(t('Issue date')) ?> <span class="req">*</span></label>
                        <input id="issue_date" name="issue_date" type="date" value="<?= e(old('issue_date', (string) $document['issue_date'])) ?>" required class="<?= has_error('issue_date') ? 'is-invalid' : '' ?>">
                        <?php if (has_error('issue_date')): ?><p class="field-error"><?= e(field_error('issue_date')) ?></p><?php endif; ?>
                    </div>

                    <?php if ($type !== 'receipt'): ?>
                    <div class="field">
                        <label for="due_date"><?= e($type === 'invoice' ? t('Due date') : t('Valid until')) ?></label>
                        <input id="due_date" name="due_date" type="date" value="<?= e(old('due_date', (string) ($document['due_date'] ?? ''))) ?>" class="<?= has_error('due_date') ? 'is-invalid' : '' ?>">
                        <?php if (has_error('due_date')): ?><p class="field-error"><?= e(field_error('due_date')) ?></p><?php endif; ?>
                        <p class="field-hint"><?= e($type === 'invoice' ? t('Leave blank if the invoice has no fixed due date.') : t('Optional — the date this quotation expires.')) ?></p>
                    </div>
                    <?php endif; ?>

                    <div class="field">
                        <label for="status"><?= e(t('Status')) ?></label>
                        <div class="select-wrap">
                            <select id="status" name="status" class="<?= has_error('status') ? 'is-invalid' : '' ?>">
                                <?php foreach ($statuses as $statusKey => $statusLabel): ?>
                                    <option value="<?= e($statusKey) ?>" <?= $selectedStatus === $statusKey ? 'selected' : '' ?>><?= e($statusLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= icon('chevron-down') ?>
                        </div>
                        <?php if (has_error('status')): ?><p class="field-error"><?= e(field_error('status')) ?></p><?php endif; ?>
                        <p class="field-hint">
                            <?= e($type === 'invoice' ? t('Partially paid and Paid are set automatically when you record payments.') : ($type === 'receipt' ? t('Drafts can be finalised later as Issued.') : t('Update this as your customer responds.'))) ?>
                        </p>
                    </div>

                    <div class="field">
                        <label for="reference"><?= e(t('Reference / PO number')) ?></label>
                        <input id="reference" name="reference" type="text" value="<?= e(old('reference', (string) ($document['reference'] ?? ''))) ?>" maxlength="120" placeholder="<?= e(t('Optional')) ?>" class="<?= has_error('reference') ? 'is-invalid' : '' ?>">
                        <?php if (has_error('reference')): ?><p class="field-error"><?= e(field_error('reference')) ?></p><?php endif; ?>
                    </div>

                    <?php if ($type === 'receipt'): ?>
                    <div class="field">
                        <label for="payment_method"><?= e(t('Payment method')) ?></label>
                        <div class="select-wrap">
                            <select id="payment_method" name="payment_method" class="<?= has_error('payment_method') ? 'is-invalid' : '' ?>">
                                <?php $selectedMethod = (string) old('payment_method', (string) ($document['payment_method'] ?? 'bank_transfer')); ?>
                                <?php foreach (payment_method_slugs() as $slug): ?>
                                    <option value="<?= e($slug) ?>" <?= $selectedMethod === $slug ? 'selected' : '' ?>><?= e(payment_method_label($slug)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= icon('chevron-down') ?>
                        </div>
                        <?php if (has_error('payment_method')): ?><p class="field-error"><?= e(field_error('payment_method')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="payment_reference"><?= e(t('Payment reference')) ?></label>
                        <input id="payment_reference" name="payment_reference" type="text" value="<?= e(old('payment_reference', (string) ($document['payment_reference'] ?? ''))) ?>" maxlength="120" placeholder="<?= e(t('Transaction, slip or cheque no.')) ?>" class="<?= has_error('payment_reference') ? 'is-invalid' : '' ?>">
                        <?php if (has_error('payment_reference')): ?><p class="field-error"><?= e(field_error('payment_reference')) ?></p><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card form-section">
                <div class="form-section-head form-section-head-row">
                    <div class="form-section-head-left">
                        <span class="form-section-icon tone-blue"><?= icon('layers') ?></span>
                        <div>
                            <h2><?= e(t('Line items')) ?></h2>
                            <p><?= e(t('Describe what you’re charging for. Tax is calculated per line.')) ?></p>
                        </div>
                    </div>
                    <button type="button" class="btn btn-white btn-sm" data-add-item><?= icon('plus') ?> <?= e(t('Add item')) ?></button>
                </div>
                <?php if (has_error('items')): ?>
                    <div class="form-alert form-alert-error form-alert-compact" role="alert"><?= icon('alert') ?><span><?= e(field_error('items')) ?></span></div>
                <?php endif; ?>
                <div class="items-table-wrap">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th class="col-desc"><?= e(t('Description')) ?></th>
                                <th class="col-qty"><?= e(t('Qty')) ?></th>
                                <th class="col-price"><?= e(t('Unit price')) ?></th>
                                <th class="col-tax"><?= e(t('Tax')) ?></th>
                                <th class="col-total"><?= e(t('Amount')) ?></th>
                                <th class="col-remove"><span class="sr-only"><?= e(t('Remove')) ?></span></th>
                            </tr>
                        </thead>
                        <tbody data-items-body>
                            <?php foreach ($items as $item): ?>
                                <?php $lineTotal = round((float) ($item['quantity'] ?? 0) * (float) ($item['unit_price'] ?? 0), 2); ?>
                                <tr class="item-row">
                                    <td class="col-desc" data-label="<?= e(t('Description')) ?>">
                                        <input type="text" name="description[]" value="<?= e((string) ($item['description'] ?? '')) ?>" placeholder="<?= e(t('e.g. Brand identity design')) ?>" maxlength="500" data-desc aria-label="<?= e(t('Item description')) ?>">
                                    </td>
                                    <td class="col-qty" data-label="<?= e(t('Qty')) ?>">
                                        <input type="number" name="quantity[]" value="<?= e((string) ($item['quantity'] ?? '1')) ?>" min="0.001" step="0.001" data-qty aria-label="<?= e(t('Quantity')) ?>">
                                    </td>
                                    <td class="col-price" data-label="<?= e(t('Unit price')) ?>">
                                        <div class="input-prefix">
                                            <span><?= e($symbol) ?></span>
                                            <input type="number" name="unit_price[]" value="<?= e(number_format((float) ($item['unit_price'] ?? 0), 2, '.', '')) ?>" min="0" step="0.01" data-price aria-label="<?= e(t('Unit price')) ?>">
                                        </div>
                                    </td>
                                    <td class="col-tax" data-label="<?= e(t('Tax')) ?>">
                                        <div class="input-suffix">
                                            <input type="number" name="tax_rate[]" value="<?= e(number_format((float) ($item['tax_rate'] ?? $defaultTax), 2, '.', '')) ?>" min="0" max="100" step="0.01" data-tax aria-label="<?= e(t('Tax rate')) ?>">
                                            <span>%</span>
                                        </div>
                                    </td>
                                    <td class="col-total item-total" data-label="<?= e(t('Amount')) ?>">
                                        <span data-line-total><?= e(money($lineTotal, $currency)) ?></span>
                                    </td>
                                    <td class="col-remove">
                                        <button type="button" class="icon-btn icon-btn-quiet icon-btn-danger" data-remove-item aria-label="<?= e(t('Remove item')) ?>" title="<?= e(t('Remove item')) ?>"><?= icon('x') ?></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <button type="button" class="add-item-link" data-add-item><?= icon('plus') ?> <?= e(t('Add another line item')) ?></button>
                <noscript><p class="field-hint"><?= e(t('Enable JavaScript to add or remove line items.')) ?></p></noscript>
            </section>

            <section class="card form-section">
                <div class="form-section-head">
                    <span class="form-section-icon tone-amber"><?= icon('edit') ?></span>
                    <div>
                        <h2><?= e(t('Notes & terms')) ?></h2>
                        <p><?= e(t('Optional details your customer will see on the document.')) ?></p>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="field field-span-2">
                        <label for="notes"><?= e(t('Notes')) ?></label>
                        <textarea id="notes" name="notes" rows="3" maxlength="5000" placeholder="<?= e(t('A short message, scope summary or thank-you note…')) ?>" class="<?= has_error('notes') ? 'is-invalid' : '' ?>"><?= e(old('notes', (string) ($document['notes'] ?? ''))) ?></textarea>
                        <?php if (has_error('notes')): ?><p class="field-error"><?= e(field_error('notes')) ?></p><?php endif; ?>
                    </div>
                    <div class="field field-span-2">
                        <label for="terms"><?= e(t('Terms & conditions')) ?></label>
                        <textarea id="terms" name="terms" rows="3" maxlength="5000" placeholder="<?= e(t('e.g. 50% deposit required. Quotes are valid for 14 days.')) ?>" class="<?= has_error('terms') ? 'is-invalid' : '' ?>"><?= e(old('terms', (string) ($document['terms'] ?? ''))) ?></textarea>
                        <?php if (has_error('terms')): ?><p class="field-error"><?= e(field_error('terms')) ?></p><?php endif; ?>
                    </div>
                </div>
            </section>
        </div>

        <aside class="doc-form-aside">
            <section class="card summary-card">
                <div class="summary-head">
                    <div>
                        <h2><?= e(t('Summary')) ?></h2>
                        <p><?= e(t('Live preview')) ?></p>
                    </div>
                    <span class="currency-chip"><?= e($currency) ?></span>
                </div>
                <div class="summary-row"><span><?= e(t('Subtotal')) ?></span><span data-summary-subtotal><?= e(money($initialSubtotal, $currency)) ?></span></div>
                <div class="summary-row"><span><?= e(t('Tax')) ?></span><span data-summary-tax><?= e(money($initialTax, $currency)) ?></span></div>
                <div class="summary-divider"></div>
                <div class="summary-total"><span><?= e(t('Total')) ?></span><strong data-summary-total><?= e(money($initialTotal, $currency)) ?></strong></div>

                <div class="field summary-discount">
                    <label for="discount"><?= e(t('Discount')) ?> <span class="label-note"><?= e(t('fixed amount')) ?></span></label>
                    <div class="input-prefix">
                        <span><?= e($symbol) ?></span>
                        <input id="discount" name="discount" type="number" value="<?= e(number_format($initialDiscount, 2, '.', '')) ?>" min="0" step="0.01" data-discount class="<?= has_error('discount') ? 'is-invalid' : '' ?>">
                    </div>
                    <?php if (has_error('discount')): ?><p class="field-error"><?= e(field_error('discount')) ?></p><?php endif; ?>
                    <p class="field-hint"><?= e(t('Deducted from the total after tax.')) ?></p>
                </div>

                <div class="summary-note"><?= icon('shield') ?> <?= e(t('Totals are validated and recalculated on the server when you save.')) ?></div>

                <div class="summary-actions">
                    <a class="btn btn-white btn-block" href="<?= e($backUrl) ?>"><?= e(t('Cancel')) ?></a>
                    <button type="submit" class="btn btn-primary btn-lg btn-block" <?= empty($customers) ? 'disabled' : '' ?>>
                        <?= icon('check') ?>
                        <?php if ($isEdit): ?><?= e(t('Save changes')) ?><?php else: ?><?= e($newLabel) ?><?php endif; ?>
                    </button>
                    <?php if (empty($customers)): ?><p class="field-error text-center"><?= e(t('Add a customer first to enable saving.')) ?></p><?php endif; ?>
                </div>
            </section>

            <section class="card tips-card">
                <h3><?= icon('sparkles') ?> <?= e(t('Good to know')) ?></h3>
                <ul>
                    <li><?= e(t('Number :number is assigned automatically when you save.', ['number' => $exampleNumber])) ?></li>
                    <li><?= e(t('You can save as a draft and come back to edit it any time.')) ?></li>
                    <li><?= e($type === 'invoice' ? t('Record a payment from the invoice page to issue a receipt automatically.') : ($type === 'quotation' ? t('Convert an accepted quotation into an invoice in one click.') : t('Receipts created from an invoice are linked to that payment.'))) ?></li>
                </ul>
            </section>
        </aside>
    </div>
</form>

<template id="item-row-template">
    <tr class="item-row">
        <td class="col-desc" data-label="<?= e(t('Description')) ?>">
            <input type="text" name="description[]" value="" placeholder="<?= e(t('e.g. Brand identity design')) ?>" maxlength="500" data-desc aria-label="<?= e(t('Item description')) ?>">
        </td>
        <td class="col-qty" data-label="<?= e(t('Qty')) ?>">
            <input type="number" name="quantity[]" value="1" min="0.001" step="0.001" data-qty aria-label="<?= e(t('Quantity')) ?>">
        </td>
        <td class="col-price" data-label="<?= e(t('Unit price')) ?>">
            <div class="input-prefix">
                <span><?= e($symbol) ?></span>
                <input type="number" name="unit_price[]" value="0.00" min="0" step="0.01" data-price aria-label="<?= e(t('Unit price')) ?>">
            </div>
        </td>
        <td class="col-tax" data-label="<?= e(t('Tax')) ?>">
            <div class="input-suffix">
                <input type="number" name="tax_rate[]" value="<?= e(number_format($defaultTax, 2, '.', '')) ?>" min="0" max="100" step="0.01" data-tax aria-label="<?= e(t('Tax rate')) ?>">
                <span>%</span>
            </div>
        </td>
        <td class="col-total item-total" data-label="<?= e(t('Amount')) ?>"><span data-line-total><?= e(money(0, $currency)) ?></span></td>
        <td class="col-remove">
            <button type="button" class="icon-btn icon-btn-quiet icon-btn-danger" data-remove-item aria-label="<?= e(t('Remove item')) ?>" title="<?= e(t('Remove item')) ?>"><?= icon('x') ?></button>
        </td>
    </tr>
</template>
