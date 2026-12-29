<div class="auth-heading">
    <span class="auth-kicker"><?= icon('sparkles') ?> <?= e(t('Free to get started')) ?></span>
    <h1><?= e(t('Create your workspace')) ?></h1>
    <p><?= e(t('Start with one company. Add more whenever you need.')) ?></p>
</div>

<form method="post" action="<?= url('/signup') ?>" class="form-stack" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="full_name"><?= e(t('Full name')) ?></label>
        <div class="input-icon">
            <?= icon('users') ?>
            <input id="full_name" name="full_name" type="text" value="<?= e(old('full_name')) ?>" autocomplete="name" required maxlength="120" autofocus placeholder="<?= e(t('Alex Morgan')) ?>" class="<?= has_error('full_name') ? 'is-invalid' : '' ?>">
        </div>
        <?php if (has_error('full_name')): ?><p class="field-error"><?= e(field_error('full_name')) ?></p><?php endif; ?>
    </div>
    <div class="field">
        <label for="email"><?= e(t('Work email')) ?></label>
        <div class="input-icon">
            <?= icon('mail') ?>
            <input id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="email" required maxlength="190" placeholder="<?= e(t('you@company.com')) ?>" class="<?= has_error('email') ? 'is-invalid' : '' ?>">
        </div>
        <?php if (has_error('email')): ?><p class="field-error"><?= e(field_error('email')) ?></p><?php endif; ?>
    </div>
    <div class="field">
        <label for="company_name"><?= e(t('Company name')) ?></label>
        <div class="input-icon">
            <?= icon('building') ?>
            <input id="company_name" name="company_name" type="text" value="<?= e(old('company_name')) ?>" autocomplete="organization" required maxlength="150" placeholder="<?= e(t('Your first company or studio')) ?>" class="<?= has_error('company_name') ? 'is-invalid' : '' ?>">
        </div>
        <?php if (has_error('company_name')): ?><p class="field-error"><?= e(field_error('company_name')) ?></p><?php endif; ?>
    </div>
    <div class="field-row">
        <div class="field">
            <label for="password"><?= e(t('Password')) ?></label>
            <div class="input-icon">
                <?= icon('lock') ?>
                <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="128" placeholder="<?= e(t('8+ characters')) ?>" class="<?= has_error('password') ? 'is-invalid' : '' ?>">
            </div>
            <?php if (has_error('password')): ?><p class="field-error"><?= e(field_error('password')) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="password_confirmation"><?= e(t('Confirm password')) ?></label>
            <div class="input-icon">
                <?= icon('lock') ?>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required maxlength="128" placeholder="<?= e(t('Repeat password')) ?>" class="<?= has_error('password_confirmation') ? 'is-invalid' : '' ?>">
            </div>
            <?php if (has_error('password_confirmation')): ?><p class="field-error"><?= e(field_error('password_confirmation')) ?></p><?php endif; ?>
        </div>
    </div>
    <p class="field-hint"><?= icon('shield') ?> <?= e(t('Use at least 8 characters with a letter and a number.')) ?></p>
    <button class="btn btn-primary btn-lg btn-block" type="submit">
        <?= e(t('Create account & send code')) ?> <?= icon('arrow-right') ?>
    </button>
</form>

<p class="auth-fineprint"><?= e(t('Your signup email becomes the Company Registered account. After confirming your 6-digit code, you can invite a team as Administrators, Officers or Read-only users.')) ?></p>
<div class="auth-divider"><span><?= e(t('Already have an account?')) ?></span></div>
<a class="btn btn-white btn-lg btn-block" href="<?= url('/login') ?>"><?= e(t('Sign in')) ?></a>
