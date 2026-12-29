<section class="error-card">
    <a class="brand error-brand" href="<?= url('/') ?>">
        <?= brand_mark() ?><span>Power<span class="brand-accent">Docs</span></span>
    </a>
    <span class="error-code"><?= e((string) ($code ?? 500)) ?></span>
    <h1><?= e(t((string) ($title ?? 'Something went wrong'))) ?></h1>
    <p><?= e(t((string) ($message ?? 'Please try again.'))) ?></p>
    <div class="error-actions">
        <a class="btn btn-primary" href="<?= url('/') ?>"><?= icon('arrow-left') ?> <?= e(t('Back to home')) ?></a>
        <button type="button" class="btn btn-white" data-go-back data-fallback="<?= e(url('/')) ?>"><?= e(t('Go back')) ?></button>
    </div>
</section>
