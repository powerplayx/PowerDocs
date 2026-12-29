<div class="auth-heading">
    <span class="auth-kicker"><?= icon('building') ?> <?= e(t('Multi-company workspace')) ?></span>
    <h1><?= e(t('Create a company')) ?></h1>
    <p><?= e(t('Each company keeps its own customers, documents, numbering and branding. You can switch between them at any time.')) ?></p>
</div>

<form method="post" action="<?= url('/companies') ?>" class="form-stack" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="name"><?= e(t('Company name')) ?></label>
        <div class="input-icon">
            <?= icon('building') ?>
            <input id="name" name="name" type="text" value="<?= e(old('name')) ?>" required maxlength="150" autofocus placeholder="<?= e(t('e.g. Northwind Studio')) ?>" class="<?= has_error('name') ? 'is-invalid' : '' ?>">
        </div>
        <?php if (has_error('name')): ?><p class="field-error"><?= e(field_error('name')) ?></p><?php endif; ?>
    </div>
    <div class="field">
        <label for="currency"><?= e(t('Base currency')) ?></label>
        <div class="select-wrap">
            <select id="currency" name="currency" class="<?= has_error('currency') ? 'is-invalid' : '' ?>">
                <?php foreach (supported_currencies() as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= old('currency', 'USD') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= icon('chevron-down') ?>
        </div>
        <p class="field-hint"><?= e(t('Used for new documents and dashboard totals. You can change it later in company settings.')) ?></p>
        <?php if (has_error('currency')): ?><p class="field-error"><?= e(field_error('currency')) ?></p><?php endif; ?>
    </div>
    <button class="btn btn-primary btn-lg btn-block" type="submit">
        <?= e(t('Create company')) ?> <?= icon('arrow-right') ?>
    </button>
</form>
<p class="auth-fineprint"><?= e(t('You’ll be the Company Registered account for this new company. Add Administrators, Officers or Read-only users later from company settings.')) ?></p>
