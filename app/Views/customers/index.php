<?php $canWrite = can_write_company(); ?>
<div class="page-head">
    <div>
        <span class="eyebrow"><?= icon('users') ?> <?= e(t('Manage')) ?></span>
        <h1><?= e(t('Customers')) ?></h1>
        <p><?= e(t('People and companies you bill from :company.', ['company' => $company['name']])) ?></p>
    </div>
    <div class="page-actions">
        <?php if ($canWrite): ?>
        <a class="btn btn-primary" href="<?= url('/customers/create') ?>"><?= icon('user-plus') ?> <?= e(t('Add customer')) ?></a>
        <?php else: ?>
        <span class="role-chip"><?= icon('eye') ?> <?= e(t('Read-only access')) ?></span>
        <?php endif; ?>
    </div>
</div>

<section class="card list-card">
    <div class="list-toolbar">
        <form method="get" action="<?= url('/customers') ?>" class="search-form" role="search">
            <div class="input-icon">
                <?= icon('search') ?>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('Search name, contact, email or phone…')) ?>" aria-label="<?= e(t('Search customers')) ?>">
            </div>
            <button type="submit" class="btn btn-white btn-sm"><?= e(t('Search')) ?></button>
            <?php if ($q !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= url('/customers') ?>"><?= e(t('Clear')) ?></a><?php endif; ?>
        </form>
        <span class="result-count"><?= e(tn(':count customer', ':count customers', $total)) ?></span>
    </div>

    <?php if (empty($customers)): ?>
        <div class="empty-state">
            <span class="empty-icon tone-amber"><?= icon('users') ?></span>
            <h2><?= e($q !== '' ? t('No customers match your search') : t('No customers yet')) ?></h2>
            <p><?= e($q !== '' ? t('Try a different name, email or phone number.') : t('Add your first customer so you can start creating quotations, invoices and receipts.')) ?></p>
            <?php if ($q !== ''): ?>
                <a class="btn btn-white" href="<?= url('/customers') ?>"><?= e(t('Clear search')) ?></a>
            <?php elseif ($canWrite): ?>
                <a class="btn btn-primary" href="<?= url('/customers/create') ?>"><?= icon('plus') ?> <?= e(t('Add your first customer')) ?></a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table customers-table">
                <thead>
                    <tr>
                        <th><?= e(t('Customer')) ?></th>
                        <th><?= e(t('Contact')) ?></th>
                        <th><?= e(t('Location')) ?></th>
                        <th class="text-center"><?= e(t('Documents')) ?></th>
                        <th class="text-right"><?= e(t('Outstanding')) ?></th>
                        <th class="text-right"><span class="sr-only"><?= e(t('Actions')) ?></span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                    <?php
                    $location = implode(', ', array_filter([
                        $customer['city'] ?? '', $customer['state'] ?? '', $customer['country'] ?? '',
                    ], static fn ($v): bool => trim((string) $v) !== ''));
                    $initialTone = (int) ((int) $customer['id'] % 5);
                    ?>
                    <tr>
                        <td>
                            <div class="customer-cell">
                                <span class="customer-dot tone-<?= $initialTone ?>"><?= e(initials((string) $customer['name'])) ?></span>
                                <div>
                                    <strong><?= e($customer['name']) ?></strong>
                                    <?php if (!empty($customer['contact_person'])): ?><small><?= e($customer['contact_person']) ?></small><?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="stacked-cell">
                                <?php if (!empty($customer['email'])): ?><span><?= e($customer['email']) ?></span><?php endif; ?>
                                <?php if (!empty($customer['phone'])): ?><small><?= e($customer['phone']) ?></small><?php endif; ?>
                                <?php if (empty($customer['email']) && empty($customer['phone'])): ?><span class="muted">—</span><?php endif; ?>
                            </div>
                        </td>
                        <td><?= $location !== '' ? e($location) : '<span class="muted">—</span>' ?></td>
                        <td class="text-center">
                            <?php if ((int) $customer['document_count'] > 0): ?>
                                <a class="count-pill" href="<?= url('/documents', ['customer_id' => (int) $customer['id']]) ?>" title="<?= e(t('View documents for :name', ['name' => $customer['name']])) ?>"><?= (int) $customer['document_count'] ?></a>
                            <?php else: ?>
                                <span class="muted">0</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <?php if ((float) $customer['outstanding'] > 0.004): ?>
                                <strong class="text-danger"><?= e(money($customer['outstanding'], (string) $company['currency'])) ?></strong>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <?php if ($canWrite): ?>
                            <div class="row-actions">
                                <a class="icon-btn icon-btn-quiet" href="<?= url('/customers/' . (int) $customer['id'] . '/edit') ?>" title="<?= e(t('Edit :name', ['name' => $customer['name']])) ?>" aria-label="<?= e(t('Edit :name', ['name' => $customer['name']])) ?>"><?= icon('edit') ?></a>
                                <?php if ((int) $customer['document_count'] === 0): ?>
                                <form method="post" action="<?= url('/customers/' . (int) $customer['id'] . '/delete') ?>" class="inline-form" data-confirm="<?= e(t('Delete :name? This cannot be undone.', ['name' => $customer['name']])) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="icon-btn icon-btn-quiet icon-btn-danger" title="<?= e(t('Delete :name', ['name' => $customer['name']])) ?>" aria-label="<?= e(t('Delete :name', ['name' => $customer['name']])) ?>"><?= icon('trash') ?></button>
                                </form>
                                <?php else: ?>
                                <button type="button" class="icon-btn icon-btn-quiet" disabled title="<?= e(t('Customers with documents cannot be deleted')) ?>" aria-label="<?= e(t('Cannot delete customer with documents')) ?>"><?= icon('trash') ?></button>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($pages > 1): ?>
<nav class="pagination" aria-label="<?= e(t('Customer pages')) ?>">
    <?php if ($page > 1): ?>
        <a class="page-btn" href="<?= e(url('/customers', array_merge($queryParams, ['page' => $page - 1]))) ?>"><?= icon('chevron-left') ?> <?= e(t('Previous')) ?></a>
    <?php endif; ?>
    <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?>
        <a class="page-btn <?= $p === $page ? 'active' : '' ?>" href="<?= e(url('/customers', array_merge($queryParams, ['page' => $p]))) ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
    <?php endfor; ?>
    <?php if ($page < $pages): ?>
        <a class="page-btn" href="<?= e(url('/customers', array_merge($queryParams, ['page' => $page + 1]))) ?>"><?= e(t('Next')) ?> <?= icon('chevron-right') ?></a>
    <?php endif; ?>
</nav>
<?php endif; ?>
