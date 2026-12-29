<?php $emailValue = (string) old('email', $emailPrefill ?? ''); ?>
<div class="auth-heading">
    <span class="auth-kicker"><?= icon('lock') ?> <?= e(t('Secure sign in')) ?></span>
    <h1><?= e(t('Welcome back')) ?></h1>
    <p><?= e(t('Sign in to pick up where you left off.')) ?></p>
</div>

<?php if (has_error('email')): ?>
<div class="form-alert form-alert-error" role="alert">
    <?= icon('alert') ?>
    <span><?= e(field_error('email')) ?></span>
</div>
<?php endif; ?>

<form method="post" action="<?= url('/login') ?>" class="form-stack" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="email"><?= e(t('Email address')) ?></label>
        <div class="input-icon">
            <?= icon('mail') ?>
            <input id="email" name="email" type="email" value="<?= e($emailValue) ?>" autocomplete="email" required autofocus placeholder="<?= e(t('you@company.com')) ?>" class="<?= has_error('email') ? 'is-invalid' : '' ?>">
        </div>
    </div>
    <div class="field">
        <div class="label-row">
            <label for="password"><?= e(t('Password')) ?></label>
        </div>
        <div class="input-icon">
            <?= icon('lock') ?>
            <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="<?= e(t('Enter your password')) ?>" class="<?= has_error('password') ? 'is-invalid' : '' ?>">
        </div>
        <?php if (has_error('password')): ?><p class="field-error"><?= e(field_error('password')) ?></p><?php endif; ?>
    </div>
    <button class="btn btn-primary btn-lg btn-block" type="submit">
        <?= e(t('Sign in')) ?> <?= icon('arrow-right') ?>
    </button>
</form>

<div class="auth-divider"><span><?= e(t('New to PowerDocs?')) ?></span></div>
<a class="btn btn-white btn-lg btn-block" href="<?= url('/signup') ?>"><?= e(t('Create a free account')) ?></a>

<?php if (is_dev_mail()): ?>
<div class="auth-tip">
    <?= icon('sparkles') ?>
    <p><strong><?= e(t('Local development:')) ?></strong> <?= e(t('new verification codes appear on the verification page and are saved as email files in')) ?> <code>storage/mail</code>.</p>
</div>
<?php endif; ?>
