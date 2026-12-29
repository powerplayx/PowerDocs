<div class="landing-page">
    <header class="landing-header">
        <nav class="landing-nav container" aria-label="<?= e(t('Main navigation')) ?>">
            <a class="brand" href="<?= url('/') ?>">
                <?= brand_mark() ?>
                <span>Power<span class="brand-accent">Docs</span></span>
            </a>
            <div class="landing-links">
                <a href="#features"><?= e(t('Features')) ?></a>
                <a href="#workflow"><?= e(t('Workflow')) ?></a>
                <a href="#documents"><?= e(t('Documents')) ?></a>
            </div>
            <div class="landing-actions">
                <?php partial('partials.preferences'); ?>
                <a class="btn btn-ghost btn-sm" href="<?= url('/login') ?>"><?= e(t('Sign in')) ?></a>
                <a class="btn btn-primary btn-sm" href="<?= url('/signup') ?>"><?= e(t('Get started')) ?> <?= icon('arrow-right') ?></a>
            </div>
        </nav>
    </header>

    <section class="hero">
        <div class="hero-mesh"></div>
        <div class="container hero-grid">
            <div class="hero-copy">
                <span class="eyebrow"><span class="pulse-dot"></span> <?= e(t('Quotations · Invoices · Receipts')) ?></span>
                <h1><?= e(t('Documents that move your business')) ?> <span class="grad-text"><?= e(t('forward.')) ?></span></h1>
                <p class="hero-lead"><?= e(t('PowerDocs keeps every quote, invoice and receipt in one calm, organised workspace — for every company you run.')) ?></p>
                <div class="hero-cta">
                    <a class="btn btn-primary btn-lg" href="<?= url('/signup') ?>"><?= e(t('Create your free account')) ?> <?= icon('arrow-right') ?></a>
                    <a class="btn btn-white btn-lg" href="<?= url('/login') ?>"><?= e(t('Sign in')) ?></a>
                </div>
                <ul class="hero-checks">
                    <li><?= icon('check-circle') ?> <?= e(t('Email-verified signup')) ?></li>
                    <li><?= icon('check-circle') ?> <?= e(t('Multi-company by design')) ?></li>
                    <li><?= icon('check-circle') ?> <?= e(t('Print-ready documents')) ?></li>
                </ul>
            </div>

            <div class="hero-visual" aria-hidden="true">
                <div class="hero-blob"></div>
                <div class="mock-doc mock-doc-main">
                    <div class="mock-doc-head">
                        <span class="mock-kicker"><?= e(t('Invoice')) ?></span>
                        <span class="badge badge-green"><?= e(t('Paid')) ?></span>
                    </div>
                    <div class="mock-number">INV-2026-0042</div>
                    <div class="mock-bill-row">
                        <div class="mock-bill-to">
                            <small><?= e(t('Billed to')) ?></small>
                            <strong>Northwind Studio</strong>
                            <span>hello@northwind.co</span>
                        </div>
                        <div class="mock-meta">
                            <small><?= e(t('Issue date')) ?></small>
                                            <strong><?= e(format_date('2026-12-12')) ?></strong>
                            <small><?= e(t('Due date')) ?></small>
                                            <strong><?= e(format_date('2027-01-11')) ?></strong>
                        </div>
                    </div>
                    <div class="mock-lines">
                        <div><span><?= e(t('Brand identity system')) ?></span><strong>$3,200.00</strong></div>
                        <div><span><?= e(t('Website design & build')) ?></span><strong>$1,200.00</strong></div>
                        <div><span><?= e(t('Care plan · monthly')) ?></span><strong>$420.00</strong></div>
                    </div>
                    <div class="mock-total">
                        <span><?= e(t('Total paid')) ?></span>
                        <strong>$4,820.00</strong>
                    </div>
                </div>

                <div class="mock-float mock-quote-float">
                    <span class="type-icon tone-violet"><?= icon('edit') ?></span>
                    <div><small><?= e(t('Quotation accepted')) ?></small><strong>QUO-2026-0018</strong></div>
                    <span class="float-amount">$6,400</span>
                </div>
                <div class="mock-float mock-receipt-float">
                    <span class="type-icon tone-green"><?= icon('receipt') ?></span>
                    <div><small><?= e(t('Receipt issued')) ?></small><strong>REC-2026-0031</strong></div>
                    <span class="float-check"><?= icon('check') ?></span>
                </div>
                <div class="mock-float mock-payment-float">
                    <span class="payment-spark"><?= icon('trending') ?></span>
                    <div><small><?= e(t('Payment received')) ?></small><strong>+ $4,820.00</strong></div>
                </div>
            </div>
        </div>
    </section>

    <section class="trust-strip">
        <div class="container trust-grid">
            <div class="trust-item"><strong>3</strong><span><?= e(t('Connected document types')) ?></span></div>
            <div class="trust-item"><strong>∞</strong><span><?= e(t('Companies per account')) ?></span></div>
            <div class="trust-item"><strong><?= e(t('6-digit')) ?></strong><span><?= e(t('Email verification code')) ?></span></div>
            <div class="trust-item"><strong><?= e(t('1 click')) ?></strong><span><?= e(t('Quote to invoice to receipt')) ?></span></div>
        </div>
    </section>

    <section class="landing-section" id="features">
        <div class="container">
            <div class="section-heading">
                <span class="eyebrow"><?= e(t('Everything in one place')) ?></span>
                <h2><?= e(t('From first quote to final receipt.')) ?></h2>
                <p><?= e(t('Stop juggling spreadsheets and disconnected templates. PowerDocs keeps the whole document trail connected, tidy and ready to share.')) ?></p>
            </div>
            <div class="feature-grid">
                <article class="feature-card">
                    <span class="feature-icon tone-indigo"><?= icon('building') ?></span>
                    <h3><?= e(t('Multi-company workspaces')) ?></h3>
                    <p><?= e(t('Run several businesses from one login. Each company has its own customers, numbering, branding, team and dashboard.')) ?></p>
                </article>
                <article class="feature-card">
                    <span class="feature-icon tone-violet"><?= icon('edit') ?></span>
                    <h3><?= e(t('Quotations that convert')) ?></h3>
                    <p><?= e(t('Build a clear, itemised quote with tax and discounts. When the customer says yes, turn it into an invoice in one click.')) ?></p>
                </article>
                <article class="feature-card">
                    <span class="feature-icon tone-blue"><?= icon('file') ?></span>
                    <h3><?= e(t('Invoices with live balances')) ?></h3>
                    <p><?= e(t('Send polished invoices, record full or partial payments, and see exactly what is still outstanding — including overdue amounts.')) ?></p>
                </article>
                <article class="feature-card">
                    <span class="feature-icon tone-green"><?= icon('receipt') ?></span>
                    <h3><?= e(t('Receipts issued automatically')) ?></h3>
                    <p><?= e(t('Every payment creates a numbered receipt linked back to its invoice. Manual receipts are just as easy to add.')) ?></p>
                </article>
                <article class="feature-card">
                    <span class="feature-icon tone-amber"><?= icon('shield') ?></span>
                    <h3><?= e(t('Role-based team access')) ?></h3>
                    <p><?= e(t('The signup email manages the team as Company Registered. Add Administrators, Officers and Read-only users with confidence.')) ?></p>
                </article>
                <article class="feature-card">
                    <span class="feature-icon tone-rose"><?= icon('share') ?></span>
                    <h3><?= e(t('Share, print, save as PDF')) ?></h3>
                    <p><?= e(t('Send a private public link, revoke it at any time, or print any document with a clean, customer-ready layout.')) ?></p>
                </article>
            </div>
        </div>
    </section>

    <section class="workflow-section" id="workflow">
        <div class="container">
            <div class="section-heading section-heading-light">
                <span class="eyebrow eyebrow-on-dark"><?= e(t('A simpler workflow')) ?></span>
                <h2><?= e(t('Three steps from “hello” to “paid”.')) ?></h2>
                <p><?= e(t('Each document carries the right details forward, so you never retype a customer, an item or a total.')) ?></p>
            </div>
            <div class="workflow-grid">
                <article class="workflow-card">
                    <div class="workflow-step">01</div>
                    <span class="workflow-icon tone-violet"><?= icon('edit') ?></span>
                    <h3><?= e(t('Create a quotation')) ?></h3>
                    <p><?= e(t('Add your customer, line items, tax and terms. Save it as a draft, send it, then mark it accepted.')) ?></p>
                    <div class="workflow-preview">
                        <span class="badge badge-violet"><?= e(t('Quotation')) ?></span>
                        <strong>QUO-2026-0018</strong>
                        <span class="workflow-amount">$6,400.00</span>
                    </div>
                </article>
                <article class="workflow-card">
                    <div class="workflow-step">02</div>
                    <span class="workflow-icon tone-blue"><?= icon('file') ?></span>
                    <h3><?= e(t('Convert to an invoice')) ?></h3>
                    <p><?= e(t('One click copies the customer and every line item into a new invoice with a fresh number and due date.')) ?></p>
                    <div class="workflow-preview">
                        <span class="badge badge-blue"><?= e(t('Invoice')) ?></span>
                        <strong>INV-2026-0042</strong>
                        <span class="workflow-amount">$6,400.00</span>
                    </div>
                </article>
                <article class="workflow-card">
                    <div class="workflow-step">03</div>
                    <span class="workflow-icon tone-green"><?= icon('banknote') ?></span>
                    <h3><?= e(t('Record payment & issue a receipt')) ?></h3>
                    <p><?= e(t('Enter the amount received and a receipt is issued instantly. The invoice balance updates itself.')) ?></p>
                    <div class="workflow-preview">
                        <span class="badge badge-green"><?= e(t('Receipt')) ?></span>
                        <strong>REC-2026-0031</strong>
                        <span class="workflow-amount">$6,400.00</span>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="landing-section documents-section" id="documents">
        <div class="container documents-grid">
            <div class="documents-copy">
                <span class="eyebrow"><?= e(t('Built for real work')) ?></span>
                <h2><?= e(t('Every company gets its own tidy corner.')) ?></h2>
                <p><?= e(t('Switch between companies from the top bar. Everything inside — customers, document numbers, logos, bank details and team access — stays with the right business.')) ?></p>
                <ul class="check-list">
                    <li><span><?= icon('check') ?></span><div><strong><?= e(t('Separate numbering per company')) ?></strong><small><?= e(t('Quotations, invoices and receipts count independently, year by year.')) ?></small></div></li>
                    <li><span><?= icon('check') ?></span><div><strong><?= e(t('Branded documents')) ?></strong><small><?= e(t('Add your logo, address, tax ID, payment details and footer.')) ?></small></div></li>
                    <li><span><?= icon('check') ?></span><div><strong><?= e(t('Team access when you need it')) ?></strong><small><?= e(t('Invite verified PowerDocs users as Administrators, Officers or Read-only users.')) ?></small></div></li>
                </ul>
                <a class="btn btn-primary" href="<?= url('/signup') ?>"><?= e(t('Start with your first company')) ?> <?= icon('arrow-right') ?></a>
            </div>
            <div class="documents-visual" aria-hidden="true">
                <div class="mini-paper mini-paper-back">
                    <span class="mini-kicker"><?= e(t('Quotation')) ?></span>
                    <strong>QUO-2026-0018</strong>
                    <div class="mini-line"><span><?= e(t('Brand identity system')) ?></span><span>$3,200.00</span></div>
                    <div class="mini-line"><span><?= e(t('Website design & build')) ?></span><span>$1,850.00</span></div>
                    <div class="mini-total"><span><?= e(t('Total')) ?></span><span>$5,050.00</span></div>
                </div>
                <div class="mini-paper mini-paper-front">
                    <div class="mini-paper-head">
                        <span class="mini-monogram">NW</span>
                        <div><span class="mini-kicker"><?= e(t('Invoice')) ?></span><strong>INV-2026-0042</strong></div>
                        <span class="badge badge-green"><?= e(t('Paid')) ?></span>
                    </div>
                <div class="mini-meta"><span><?= e(t('Billed to')) ?> <strong>Northwind Studio</strong></span><span><?= e(t('Due')) ?> <strong><?= e(format_date('2027-01-11')) ?></strong></span></div>
                    <div class="mini-line"><span><?= e(t('Brand identity system')) ?></span><span>$3,200.00</span></div>
                    <div class="mini-line"><span><?= e(t('Website design & build')) ?></span><span>$1,200.00</span></div>
                    <div class="mini-line"><span><?= e(t('Care plan · monthly')) ?></span><span>$420.00</span></div>
                    <div class="mini-total"><span><?= e(t('Balance due')) ?></span><span>$0.00</span></div>
                    <div class="mini-paid"><?= icon('check-circle') ?> <?= e(t('Paid in full')) ?></div>
                </div>
                <div class="visual-chip visual-chip-one"><span class="type-icon tone-violet"><?= icon('layers') ?></span> <?= e(t('2 companies')) ?></div>
                <div class="visual-chip visual-chip-two"><span class="type-icon tone-green"><?= icon('lock') ?></span> <?= e(t('Verified account')) ?></div>
            </div>
        </div>
    </section>

    <section class="cta-section">
        <div class="container">
            <div class="cta-panel">
                <div class="cta-glow"></div>
                <div class="cta-copy">
                    <span class="eyebrow eyebrow-on-dark"><?= e(t('Ready when you are')) ?></span>
                    <h2><?= e(t('Give every document a proper home.')) ?></h2>
                    <p><?= e(t('Create your account, confirm your email code and start sending polished quotations, invoices and receipts today.')) ?></p>
                </div>
                <div class="cta-actions">
                    <a class="btn btn-white btn-lg" href="<?= url('/signup') ?>"><?= e(t('Get started free')) ?> <?= icon('arrow-right') ?></a>
                    <span><?= icon('shield') ?> <?= e(t('Verified signup · No card required')) ?></span>
                </div>
            </div>
        </div>
    </section>

    <footer class="landing-footer">
        <div class="container landing-footer-grid">
            <div>
                <a class="brand" href="<?= url('/') ?>"><?= brand_mark() ?><span>Power<span class="brand-accent">Docs</span></span></a>
                <p><?= e(t('A calm, connected document workspace for people who run things.')) ?></p>
            </div>
            <div class="landing-footer-links">
                <a href="#features"><?= e(t('Features')) ?></a>
                <a href="#workflow"><?= e(t('Workflow')) ?></a>
                <a href="<?= url('/login') ?>"><?= e(t('Sign in')) ?></a>
                <a href="<?= url('/signup') ?>"><?= e(t('Create account')) ?></a>
            </div>
        </div>
        <div class="container landing-footer-bottom">
            <span>© <?= date('Y') ?> <?= e(config('app.name', 'PowerDocs')) ?>. <?= e(t('All rights reserved.')) ?></span>
            <span><?= e(t('Quotations · Invoices · Receipts')) ?> · v<?= e(app_version()) ?></span>
        </div>
    </footer>
</div>
