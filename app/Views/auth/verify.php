<div class="auth-heading">
    <span class="auth-kicker"><?= icon('mail') ?> <?= e(t('One last step')) ?></span>
    <h1><?= e(t('Check your inbox')) ?></h1>
    <p><?= e(t('We sent a 6-digit verification code to')) ?> <strong><?= e($email) ?></strong>. <?= e(t('Enter it below to activate your workspace.')) ?></p>
</div>

<?php if (!empty($devCode)): ?>
<div class="dev-code-panel">
    <div class="dev-code-copy">
        <span class="dev-code-label"><?= icon('sparkles') ?> <?= e(t('Local development preview')) ?></span>
        <p><?= e(t('Email delivery is set to')) ?> <code>log</code>, <?= e(t('so your code is shown here and saved in')) ?> <code>storage/mail</code>.</p>
    </div>
    <div class="dev-code-row">
        <span class="dev-code-value"><?= e($devCode) ?></span>
        <button type="button" class="btn btn-white btn-sm" data-fill-code="<?= e($devCode) ?>"><?= e(t('Use this code')) ?></button>
    </div>
</div>
<?php endif; ?>

<form method="post" action="<?= url('/verify') ?>" class="form-stack verify-form" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="code" class="sr-only"><?= e(t('6-digit verification code')) ?></label>
        <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus placeholder="••••••" class="code-input" data-code-input aria-label="<?= e(t('6-digit verification code')) ?>">
    </div>
    <p class="field-hint field-hint-center"><?= icon('clock') ?> <?= e(t('The code expires in :minutes minutes.', ['minutes' => (int) $ttlMinutes])) ?></p>
    <button class="btn btn-primary btn-lg btn-block" type="submit">
        <?= e(t('Verify email & open workspace')) ?> <?= icon('arrow-right') ?>
    </button>
</form>

<div class="verify-footer">
    <span><?= e(t('Didn’t receive it?')) ?></span>
    <form method="post" action="<?= url('/verify/resend') ?>" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-ghost btn-sm" data-resend-btn data-wait="<?= (int) $resendIn ?>" data-label-wait="<?= e(t('Resend in :seconds s', ['seconds' => '__SECONDS__'])) ?>" data-label-ready="<?= e(t('Resend code')) ?>" <?= $resendIn > 0 ? 'disabled' : '' ?>>
            <span data-resend-label><?= $resendIn > 0 ? e(t('Resend in :seconds s', ['seconds' => (int) $resendIn])) : e(t('Resend code')) ?></span>
        </button>
    </form>
</div>

<div class="auth-divider"><span><?= e(t('Wrong email address?')) ?></span></div>
<a class="btn btn-white btn-block" href="<?= url('/signup', ['new' => 1]) ?>"><?= e(t('Start over with a different email')) ?></a>
