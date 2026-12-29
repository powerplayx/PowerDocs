<?php
$currentLocale = locale();
$currentTheme = theme();
$preferenceRedirect = current_relative_uri();
?>
<div class="pref-controls" role="group" aria-label="<?= e(t('Display preferences')) ?>">
    <form method="post" action="<?= url('/preferences/language') ?>" class="pref-form">
        <?= csrf_field() ?>
        <input type="hidden" name="redirect_to" value="<?= e($preferenceRedirect) ?>">
        <div class="lang-switch">
            <button type="submit" name="language" value="en" class="lang-btn <?= $currentLocale === 'en' ? 'active' : '' ?>" lang="en" aria-pressed="<?= $currentLocale === 'en' ? 'true' : 'false' ?>" title="<?= e(t('Switch to English')) ?>">EN</button>
            <button type="submit" name="language" value="th" class="lang-btn <?= $currentLocale === 'th' ? 'active' : '' ?>" lang="th" aria-pressed="<?= $currentLocale === 'th' ? 'true' : 'false' ?>" title="<?= e(t('Switch to Thai')) ?>">TH</button>
        </div>
    </form>
    <form method="post" action="<?= url('/preferences/theme') ?>" class="pref-form">
        <?= csrf_field() ?>
        <input type="hidden" name="redirect_to" value="<?= e($preferenceRedirect) ?>">
        <button type="submit" name="theme" value="<?= $currentTheme === 'dark' ? 'light' : 'dark' ?>" class="icon-btn theme-toggle" aria-label="<?= e($currentTheme === 'dark' ? t('Switch to light theme') : t('Switch to dark theme')) ?>" title="<?= e($currentTheme === 'dark' ? t('Light theme') : t('Dark theme')) ?>">
            <?= icon($currentTheme === 'dark' ? 'sun' : 'moon') ?>
        </button>
    </form>
</div>
