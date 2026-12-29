<?php
$isEdit = $customer !== null;
$formAction = $isEdit ? url('/customers/' . (int) $customer['id']) : url('/customers');
$v = static fn (string $key): string => (string) old($key, (string) ($customer[$key] ?? ''));
$heading = $isEdit ? t('Edit customer') : t('Add customer');
?>
<div class="page-head">
    <div>
        <a class="breadcrumb" href="<?= url('/customers') ?>"><?= icon('arrow-left') ?> <?= e(t('Back to customers')) ?></a>
        <h1><?= e($heading) ?></h1>
        <p><?= e($isEdit ? t('Update the billing details for :name.', ['name' => (string) $customer['name']]) : t('Save the details once, then reuse them on every document.')) ?></p>
    </div>
</div>

<form method="post" action="<?= e($formAction) ?>" class="form-page" novalidate>
    <?= csrf_field() ?>

    <section class="card form-section">
        <div class="form-section-head">
            <span class="form-section-icon tone-indigo"><?= icon('users') ?></span>
            <div>
                <h2><?= e(t('Customer details')) ?></h2>
                <p><?= e(t('The name and contact details shown on documents.')) ?></p>
            </div>
        </div>
        <div class="form-grid">
            <div class="field field-span-2">
                <label for="name"><?= e(t('Customer or company name')) ?> <span class="req">*</span></label>
                <input id="name" name="name" type="text" value="<?= e($v('name')) ?>" required maxlength="160" autofocus placeholder="<?= e(t('e.g. Northwind Studio')) ?>" class="<?= has_error('name') ? 'is-invalid' : '' ?>">
                <?php if (has_error('name')): ?><p class="field-error"><?= e(field_error('name')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="contact_person"><?= e(t('Contact person')) ?></label>
                <input id="contact_person" name="contact_person" type="text" value="<?= e($v('contact_person')) ?>" maxlength="120" placeholder="<?= e(t('e.g. Jamie Chen')) ?>" class="<?= has_error('contact_person') ? 'is-invalid' : '' ?>">
                <?php if (has_error('contact_person')): ?><p class="field-error"><?= e(field_error('contact_person')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="email"><?= e(t('Email address')) ?></label>
                <input id="email" name="email" type="email" value="<?= e($v('email')) ?>" maxlength="190" placeholder="billing@customer.com" class="<?= has_error('email') ? 'is-invalid' : '' ?>">
                <?php if (has_error('email')): ?><p class="field-error"><?= e(field_error('email')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="phone"><?= e(t('Phone number')) ?></label>
                <input id="phone" name="phone" type="text" value="<?= e($v('phone')) ?>" maxlength="50" placeholder="+1 555 012 3456" class="<?= has_error('phone') ? 'is-invalid' : '' ?>">
                <?php if (has_error('phone')): ?><p class="field-error"><?= e(field_error('phone')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="tax_id"><?= e(t('Tax ID / VAT number')) ?></label>
                <input id="tax_id" name="tax_id" type="text" value="<?= e($v('tax_id')) ?>" maxlength="80" placeholder="<?= e(t('Optional')) ?>" class="<?= has_error('tax_id') ? 'is-invalid' : '' ?>">
                <?php if (has_error('tax_id')): ?><p class="field-error"><?= e(field_error('tax_id')) ?></p><?php endif; ?>
            </div>
        </div>
    </section>

    <section class="card form-section">
        <div class="form-section-head">
            <span class="form-section-icon tone-blue"><?= icon('building') ?></span>
            <div>
                <h2><?= e(t('Billing address')) ?></h2>
                <p><?= e(t('Shown in the “Bill to” block on invoices and quotations.')) ?></p>
            </div>
        </div>
        <div class="form-grid">
            <div class="field field-span-2">
                <label for="billing_address"><?= e(t('Street address')) ?></label>
                <input id="billing_address" name="billing_address" type="text" value="<?= e($v('billing_address')) ?>" maxlength="255" placeholder="<?= e(t('Street, building, suite')) ?>" class="<?= has_error('billing_address') ? 'is-invalid' : '' ?>">
                <?php if (has_error('billing_address')): ?><p class="field-error"><?= e(field_error('billing_address')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="city"><?= e(t('City')) ?></label>
                <input id="city" name="city" type="text" value="<?= e($v('city')) ?>" maxlength="100" class="<?= has_error('city') ? 'is-invalid' : '' ?>">
                <?php if (has_error('city')): ?><p class="field-error"><?= e(field_error('city')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="state"><?= e(t('State / region')) ?></label>
                <input id="state" name="state" type="text" value="<?= e($v('state')) ?>" maxlength="100" class="<?= has_error('state') ? 'is-invalid' : '' ?>">
                <?php if (has_error('state')): ?><p class="field-error"><?= e(field_error('state')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="postal_code"><?= e(t('Postal code')) ?></label>
                <input id="postal_code" name="postal_code" type="text" value="<?= e($v('postal_code')) ?>" maxlength="30" class="<?= has_error('postal_code') ? 'is-invalid' : '' ?>">
                <?php if (has_error('postal_code')): ?><p class="field-error"><?= e(field_error('postal_code')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="country"><?= e(t('Country')) ?></label>
                <input id="country" name="country" type="text" value="<?= e($v('country')) ?>" maxlength="100" class="<?= has_error('country') ? 'is-invalid' : '' ?>">
                <?php if (has_error('country')): ?><p class="field-error"><?= e(field_error('country')) ?></p><?php endif; ?>
            </div>
        </div>
    </section>

    <section class="card form-section">
        <div class="form-section-head">
            <span class="form-section-icon tone-amber"><?= icon('edit') ?></span>
            <div>
                <h2><?= e(t('Private notes')) ?></h2>
                <p><?= e(t('Only your team sees these notes. They never appear on documents.')) ?></p>
            </div>
        </div>
        <div class="field">
            <label for="notes"><?= e(t('Notes')) ?></label>
            <textarea id="notes" name="notes" rows="4" maxlength="2000" placeholder="<?= e(t('Payment preferences, project context, anything useful…')) ?>" class="<?= has_error('notes') ? 'is-invalid' : '' ?>"><?= e($v('notes')) ?></textarea>
            <?php if (has_error('notes')): ?><p class="field-error"><?= e(field_error('notes')) ?></p><?php endif; ?>
        </div>
    </section>

    <div class="form-footer">
        <a class="btn btn-white" href="<?= url('/customers') ?>"><?= e(t('Cancel')) ?></a>
        <button type="submit" class="btn btn-primary"><?= icon('check') ?> <?= e($isEdit ? t('Save changes') : t('Add customer')) ?></button>
    </div>
</form>
