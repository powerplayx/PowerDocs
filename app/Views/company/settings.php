<?php
$v = static fn (string $key): string => (string) old($key, (string) ($company[$key] ?? ''));
$hasLogo = !empty($company['logo_path']) && is_file(BASE_PATH . '/public/' . ltrim((string) $company['logo_path'], '/'));
$disabled = $canManage ? '' : 'disabled';
$roleLabels = company_role_labels();
$viewerRole = (string) $company['role'] === 'viewer';
?>
<div class="page-head">
    <div>
        <span class="eyebrow"><?= icon('settings') ?> <?= e(t('Manage')) ?></span>
        <h1><?= e(t('Company settings')) ?></h1>
        <p><?= e(t('Branding, document defaults and team access for :company.', ['company' => $company['name']])) ?></p>
    </div>
    <div class="page-actions">
        <span class="role-chip"><?= icon('shield') ?> <?= e(t('You are :role', ['role' => role_label((string) $company['role'])])) ?></span>
        <?php if ($canManage): ?>
        <a class="btn btn-white" href="<?= url('/documents/create', ['type' => 'invoice']) ?>"><?= icon('eye') ?> <?= e(t('Preview new invoice')) ?></a>
        <?php endif; ?>
    </div>
</div>

<?php if (!$canManage): ?>
<div class="notice notice-info">
    <?= icon('lock') ?>
    <div>
        <strong><?= e(t('Settings are view-only for your role')) ?></strong>
        <p>
            <?php if ($viewerRole): ?>
                <?= e(t('You have read-only access to this company. You can browse documents, customers and reports, but cannot make changes.')) ?>
            <?php else: ?>
                <?= e(t('As an Officer you can create and manage documents and customers, but only the Company Registered account and Administrators can change settings and branding.')) ?>
            <?php endif; ?>
        </p>
    </div>
</div>
<?php endif; ?>

<div class="settings-layout">
    <nav class="card settings-nav" aria-label="<?= e(t('Settings sections')) ?>">
        <span class="settings-nav-title"><?= e(t('On this page')) ?></span>
        <a href="#general"><?= icon('building') ?> <?= e(t('General information')) ?></a>
        <a href="#documents"><?= icon('file') ?> <?= e(t('Documents & numbering')) ?></a>
        <a href="#branding"><?= icon('upload') ?> <?= e(t('Logo & branding')) ?></a>
        <a href="#team"><?= icon('users') ?> <?= e(t('Team access')) ?></a>
        <div class="settings-nav-tip">
            <?= icon('sparkles') ?>
            <p><?= e(t('Changes apply to new and existing documents in this company only.')) ?></p>
        </div>
    </nav>

    <div class="settings-main">
        <form method="post" action="<?= url('/company') ?>" class="settings-form" novalidate>
            <?= csrf_field() ?>

            <section class="card form-section" id="general">
                <div class="form-section-head">
                    <span class="form-section-icon tone-indigo"><?= icon('building') ?></span>
                    <div>
                        <h2><?= e(t('General information')) ?></h2>
                        <p><?= e(t('These details appear in the header of every quotation, invoice and receipt.')) ?></p>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="name"><?= e(t('Company name')) ?> <span class="req">*</span></label>
                        <input id="name" name="name" type="text" value="<?= e($v('name')) ?>" required maxlength="150" class="<?= has_error('name') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('name')): ?><p class="field-error"><?= e(field_error('name')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="legal_name"><?= e(t('Legal name')) ?></label>
                        <input id="legal_name" name="legal_name" type="text" value="<?= e($v('legal_name')) ?>" maxlength="180" placeholder="<?= e(t('Optional, if different')) ?>" class="<?= has_error('legal_name') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('legal_name')): ?><p class="field-error"><?= e(field_error('legal_name')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="email"><?= e(t('Company email')) ?></label>
                        <input id="email" name="email" type="email" value="<?= e($v('email')) ?>" maxlength="190" placeholder="hello@yourcompany.com" class="<?= has_error('email') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('email')): ?><p class="field-error"><?= e(field_error('email')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="phone"><?= e(t('Phone number')) ?></label>
                        <input id="phone" name="phone" type="text" value="<?= e($v('phone')) ?>" maxlength="50" placeholder="+1 555 012 3456" class="<?= has_error('phone') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('phone')): ?><p class="field-error"><?= e(field_error('phone')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="website"><?= e(t('Website')) ?></label>
                        <input id="website" name="website" type="text" value="<?= e($v('website')) ?>" maxlength="190" placeholder="yourcompany.com" class="<?= has_error('website') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('website')): ?><p class="field-error"><?= e(field_error('website')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="tax_id"><?= e(t('Tax ID / VAT number')) ?></label>
                        <input id="tax_id" name="tax_id" type="text" value="<?= e($v('tax_id')) ?>" maxlength="80" placeholder="<?= e(t('Optional')) ?>" class="<?= has_error('tax_id') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('tax_id')): ?><p class="field-error"><?= e(field_error('tax_id')) ?></p><?php endif; ?>
                    </div>
                    <div class="field field-span-2">
                        <label for="address"><?= e(t('Street address')) ?></label>
                        <input id="address" name="address" type="text" value="<?= e($v('address')) ?>" maxlength="255" placeholder="<?= e(t('Street, building, suite')) ?>" class="<?= has_error('address') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('address')): ?><p class="field-error"><?= e(field_error('address')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="city"><?= e(t('City')) ?></label>
                        <input id="city" name="city" type="text" value="<?= e($v('city')) ?>" maxlength="100" class="<?= has_error('city') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('city')): ?><p class="field-error"><?= e(field_error('city')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="state"><?= e(t('State / region')) ?></label>
                        <input id="state" name="state" type="text" value="<?= e($v('state')) ?>" maxlength="100" class="<?= has_error('state') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('state')): ?><p class="field-error"><?= e(field_error('state')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="postal_code"><?= e(t('Postal code')) ?></label>
                        <input id="postal_code" name="postal_code" type="text" value="<?= e($v('postal_code')) ?>" maxlength="30" class="<?= has_error('postal_code') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('postal_code')): ?><p class="field-error"><?= e(field_error('postal_code')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="country"><?= e(t('Country')) ?></label>
                        <input id="country" name="country" type="text" value="<?= e($v('country')) ?>" maxlength="100" class="<?= has_error('country') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('country')): ?><p class="field-error"><?= e(field_error('country')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="currency"><?= e(t('Base currency')) ?></label>
                        <div class="select-wrap">
                            <select id="currency" name="currency" class="<?= has_error('currency') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                                <?php foreach (supported_currencies() as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= $v('currency') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= icon('chevron-down') ?>
                        </div>
                        <?php if (has_error('currency')): ?><p class="field-error"><?= e(field_error('currency')) ?></p><?php endif; ?>
                        <p class="field-hint"><?= e(t('New documents use this currency. Existing documents keep the currency they were created with.')) ?></p>
                    </div>
                </div>
            </section>

            <section class="card form-section" id="documents">
                <div class="form-section-head">
                    <span class="form-section-icon tone-blue"><?= icon('file') ?></span>
                    <div>
                        <h2><?= e(t('Documents & numbering')) ?></h2>
                        <p><?= e(t('Number formats, default tax, payment terms and the extra details printed on documents.')) ?></p>
                    </div>
                </div>
                <div class="form-grid form-grid-3">
                    <div class="field">
                        <label for="quotation_prefix"><?= e(t('Quotation prefix')) ?></label>
                        <input id="quotation_prefix" name="quotation_prefix" type="text" value="<?= e($v('quotation_prefix')) ?>" required maxlength="10" placeholder="QUO" class="<?= has_error('quotation_prefix') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('quotation_prefix')): ?><p class="field-error"><?= e(field_error('quotation_prefix')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="invoice_prefix"><?= e(t('Invoice prefix')) ?></label>
                        <input id="invoice_prefix" name="invoice_prefix" type="text" value="<?= e($v('invoice_prefix')) ?>" required maxlength="10" placeholder="INV" class="<?= has_error('invoice_prefix') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('invoice_prefix')): ?><p class="field-error"><?= e(field_error('invoice_prefix')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="receipt_prefix"><?= e(t('Receipt prefix')) ?></label>
                        <input id="receipt_prefix" name="receipt_prefix" type="text" value="<?= e($v('receipt_prefix')) ?>" required maxlength="10" placeholder="REC" class="<?= has_error('receipt_prefix') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                        <?php if (has_error('receipt_prefix')): ?><p class="field-error"><?= e(field_error('receipt_prefix')) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="default_tax_rate"><?= e(t('Default tax rate')) ?></label>
                        <div class="input-suffix">
                            <input id="default_tax_rate" name="default_tax_rate" type="number" value="<?= e($v('default_tax_rate')) ?>" min="0" max="100" step="0.01" class="<?= has_error('default_tax_rate') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                            <span>%</span>
                        </div>
                        <?php if (has_error('default_tax_rate')): ?><p class="field-error"><?= e(field_error('default_tax_rate')) ?></p><?php endif; ?>
                        <p class="field-hint"><?= e(t('Pre-filled on new document line items. You can change it per line.')) ?></p>
                    </div>
                    <div class="field">
                        <label for="default_due_days"><?= e(t('Invoice due days')) ?></label>
                        <div class="input-suffix">
                            <input id="default_due_days" name="default_due_days" type="number" value="<?= e($v('default_due_days')) ?>" min="0" max="365" step="1" class="<?= has_error('default_due_days') ? 'is-invalid' : '' ?>" <?= $disabled ?>>
                            <span><?= e(t('days')) ?></span>
                        </div>
                        <?php if (has_error('default_due_days')): ?><p class="field-error"><?= e(field_error('default_due_days')) ?></p><?php endif; ?>
                        <p class="field-hint"><?= e(t('Used to set the due date on new invoices and converted quotations.')) ?></p>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="field field-span-2">
                        <label for="bank_details"><?= e(t('Payment details')) ?></label>
                        <textarea id="bank_details" name="bank_details" rows="4" maxlength="2000" placeholder="<?= e(t('Bank name, account name, account number, routing / SWIFT, payment instructions…')) ?>" class="<?= has_error('bank_details') ? 'is-invalid' : '' ?>" <?= $disabled ?>><?= e($v('bank_details')) ?></textarea>
                        <?php if (has_error('bank_details')): ?><p class="field-error"><?= e(field_error('bank_details')) ?></p><?php endif; ?>
                        <p class="field-hint"><?= e(t('Printed on invoices under “Payment details”.')) ?></p>
                    </div>
                    <div class="field field-span-2">
                        <label for="document_footer"><?= e(t('Document footer')) ?></label>
                        <textarea id="document_footer" name="document_footer" rows="2" maxlength="1000" placeholder="<?= e(t('Thank you for your business. Payment is due within 30 days.')) ?>" class="<?= has_error('document_footer') ? 'is-invalid' : '' ?>" <?= $disabled ?>><?= e($v('document_footer')) ?></textarea>
                        <?php if (has_error('document_footer')): ?><p class="field-error"><?= e(field_error('document_footer')) ?></p><?php endif; ?>
                        <p class="field-hint"><?= e(t('A short closing note printed at the bottom of every document.')) ?></p>
                    </div>
                </div>
                <div class="prefix-preview">
                    <?= icon('sparkles') ?>
                    <div>
                        <strong><?= e(t('How numbers look')) ?></strong>
                        <p>
                            <?= icon('edit') ?> <code><?= e(strtoupper($v('quotation_prefix') ?: 'QUO')) ?>-<?= date('Y') ?>-0001</code>
                            <?= icon('file') ?> <code><?= e(strtoupper($v('invoice_prefix') ?: 'INV')) ?>-<?= date('Y') ?>-0001</code>
                            <?= icon('receipt') ?> <code><?= e(strtoupper($v('receipt_prefix') ?: 'REC')) ?>-<?= date('Y') ?>-0001</code>
                        </p>
                    </div>
                </div>
            </section>

            <?php if ($canManage): ?>
            <div class="settings-save-bar">
                <span><?= icon('shield') ?> <?= e(t('Only this company is affected.')) ?></span>
                <button type="submit" class="btn btn-primary"><?= icon('check') ?> <?= e(t('Save settings')) ?></button>
            </div>
            <?php endif; ?>
        </form>

        <section class="card form-section" id="branding">
            <div class="form-section-head">
                <span class="form-section-icon tone-violet"><?= icon('upload') ?></span>
                <div>
                    <h2><?= e(t('Logo & branding')) ?></h2>
                    <p><?= e(t('Add a logo to make every quotation, invoice and receipt instantly recognisable.')) ?></p>
                </div>
            </div>
            <div class="logo-editor">
                <div class="logo-preview <?= $hasLogo ? 'has-logo' : '' ?>">
                    <?php if ($hasLogo): ?>
                        <img src="<?= e(asset((string) $company['logo_path'])) ?>" alt="<?= e($company['name']) ?>">
                    <?php else: ?>
                        <span class="paper-monogram"><?= e(initials((string) $company['name'])) ?></span>
                    <?php endif; ?>
                </div>
                <div class="logo-editor-copy">
                    <strong><?= e($hasLogo ? t('Current company logo') : t('No logo uploaded yet')) ?></strong>
                    <p><?= e(t('Square or wide images work best. JPG, PNG or WebP, up to 2 MB. Without a logo, documents show your company initials.')) ?></p>
                    <?php if ($canManage): ?>
                    <form method="post" action="<?= url('/company/logo') ?>" enctype="multipart/form-data" class="logo-upload-form">
                        <?= csrf_field() ?>
                        <label class="btn btn-white btn-sm" for="logo-input"><?= icon('upload') ?> <?= e(t('Choose image')) ?></label>
                        <input id="logo-input" name="logo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" required data-file-input>
                        <span class="file-name" data-file-name data-label-empty="<?= e(t('No file chosen')) ?>"><?= e(t('No file chosen')) ?></span>
                        <button type="submit" class="btn btn-primary btn-sm"><?= e(t('Upload logo')) ?></button>
                    </form>
                    <?php if ($hasLogo): ?>
                    <form method="post" action="<?= url('/company/logo/remove') ?>" class="inline-form" data-confirm="<?= e(t('Remove the company logo from this workspace?')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-ghost btn-sm text-danger"><?= icon('trash') ?> <?= e(t('Remove logo')) ?></button>
                    </form>
                    <?php endif; ?>
                    <?php else: ?>
                    <p class="muted"><?= e(t('Only the Company Registered account and Administrators can upload or remove a logo.')) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="card form-section" id="team">
            <div class="card-head">
                <div>
                    <h2><?= e(t('Team access')) ?></h2>
                    <p><?= e(t('People who can work inside this company workspace.')) ?></p>
                </div>
                <span class="count-pill"><?= e(tn(':count member', ':count members', count($members))) ?></span>
            </div>
            <div class="table-wrap">
                <table class="data-table compact team-table">
                    <thead>
                        <tr>
                            <th><?= e(t('Member')) ?></th>
                            <th><?= e(t('Role')) ?></th>
                            <th><?= e(t('Joined')) ?></th>
                            <th class="text-right"><span class="sr-only"><?= e(t('Actions')) ?></span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $member): ?>
                        <tr>
                            <td>
                                <div class="customer-cell">
                                    <span class="avatar avatar-sm"><?= e(initials((string) $member['full_name'])) ?></span>
                                    <div>
                                        <strong><?= e($member['full_name']) ?></strong>
                                        <small><?= e($member['email']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="role-tag role-<?= e((string) $member['role']) ?>"><?= e($roleLabels[(string) $member['role']] ?? ucfirst((string) $member['role'])) ?></span>
                            </td>
                            <td class="nowrap"><?= e(format_date($member['created_at'])) ?></td>
                            <td class="text-right">
                                <?php if ($isOwner && $member['role'] !== 'owner'): ?>
                                <form method="post" action="<?= url('/company/team/' . (int) $member['id'] . '/remove') ?>" class="inline-form" data-confirm="<?= e(t('Remove :name from :company? They will lose access to this company’s documents.', ['name' => $member['full_name'], 'company' => $company['name']])) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-ghost btn-sm text-danger"><?= icon('trash') ?> <?= e(t('Remove')) ?></button>
                                </form>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($isOwner): ?>
            <div class="team-add">
                <div>
                    <strong><?= e(t('Add a teammate')) ?></strong>
                    <p><?= e(t('They need an existing, email-verified PowerDocs account.')) ?></p>
                </div>
                <form method="post" action="<?= url('/company/team') ?>" class="team-add-form">
                    <?= csrf_field() ?>
                    <div class="input-icon">
                        <?= icon('mail') ?>
                        <input type="email" name="email" placeholder="teammate@email.com" aria-label="<?= e(t('Teammate email')) ?>" required maxlength="190">
                    </div>
                    <div class="select-wrap">
                        <select name="role" aria-label="<?= e(t('Role')) ?>">
                            <option value="officer"><?= e(t('Officer')) ?></option>
                            <option value="admin"><?= e(t('Administrator')) ?></option>
                            <option value="viewer"><?= e(t('Read-only user')) ?></option>
                        </select>
                        <?= icon('chevron-down') ?>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm"><?= icon('user-plus') ?> <?= e(t('Add member')) ?></button>
                </form>
                <p class="field-hint"><?= e(t('Administrators can see all company documents and manage settings and branding. Officers can create and manage documents and customers. Read-only users can view the workspace but cannot change anything. Only the Company Registered account can manage the team.')) ?></p>
            </div>
            <?php else: ?>
            <div class="notice notice-info notice-compact">
                <?= icon('lock') ?>
                <div><p><?= e(t('Only the Company Registered account can add or remove team members.')) ?></p></div>
            </div>
            <?php endif; ?>
        </section>
    </div>
</div>
