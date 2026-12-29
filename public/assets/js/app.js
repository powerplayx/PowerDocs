(() => {
    'use strict';

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------------------------------------------------------------- Toasts */
    function dismissToast(toast) {
        if (!toast || toast.classList.contains('is-leaving')) return;
        toast.classList.add('is-leaving');
        window.setTimeout(() => toast.remove(), 220);
    }

    function scheduleToast(toast) {
        const isError = toast.classList.contains('toast-error');
        window.setTimeout(() => dismissToast(toast), isError ? 10000 : 7000);
    }

    function showToast(message, type = 'info') {
        let stack = $('.toast-stack');
        if (!stack) {
            stack = document.createElement('div');
            stack.className = 'toast-stack';
            stack.setAttribute('aria-live', 'polite');
            document.body.appendChild(stack);
        }
        const toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.dataset.toast = '';

        const text = document.createElement('p');
        text.textContent = message;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast-close';
        close.setAttribute('aria-label', 'Dismiss notification');
        close.dataset.toastClose = '';
        close.innerHTML = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';
        toast.append(text, close);
        stack.appendChild(toast);
        scheduleToast(toast);
    }

    function initToasts() {
        $$('[data-toast]').forEach(scheduleToast);
        document.addEventListener('click', (event) => {
            const close = event.target.closest('[data-toast-close]');
            if (close) dismissToast(close.closest('[data-toast]'));
        });
    }

    /* ------------------------------------------------------------- Dropdowns */
    function closeAllDropdowns(except = null) {
        $$('[data-dropdown].is-open').forEach((dropdown) => {
            if (dropdown === except) return;
            dropdown.classList.remove('is-open');
            const toggle = $('[data-dropdown-toggle]', dropdown);
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
        });
    }

    function initDropdowns() {
        $$('[data-dropdown]').forEach((dropdown) => {
            const toggle = $('[data-dropdown-toggle]', dropdown);
            if (!toggle) return;
            toggle.addEventListener('click', (event) => {
                event.stopPropagation();
                const willOpen = !dropdown.classList.contains('is-open');
                closeAllDropdowns(dropdown);
                dropdown.classList.toggle('is-open', willOpen);
                toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });
        });
        document.addEventListener('click', (event) => {
            if (!event.target.closest('[data-dropdown]')) closeAllDropdowns();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            const open = $('[data-dropdown].is-open');
            if (open) {
                closeAllDropdowns();
                const toggle = $('[data-dropdown-toggle]', open);
                if (toggle) toggle.focus();
            }
        });
    }

    /* --------------------------------------------------------------- Sidebar */
    function initSidebar() {
        const body = document.body;
        $$('[data-sidebar-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                body.classList.add('sidebar-open');
                const firstLink = $('.sidebar .nav-item');
                if (firstLink) window.setTimeout(() => firstLink.focus(), 260);
            });
        });
        $$('[data-sidebar-close]').forEach((element) => {
            element.addEventListener('click', () => body.classList.remove('sidebar-open'));
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') body.classList.remove('sidebar-open');
        });
    }

    /* ---------------------------------------------------------------- Confirm */
    function initConfirms() {
        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            const message = form.dataset.confirm;
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    }

    /* ----------------------------------------------------- Small form helpers */
    function initAutoSubmit() {
        $$('[data-auto-submit]').forEach((control) => {
            control.addEventListener('change', () => {
                if (control.form) control.form.submit();
            });
        });
    }

    function initFileInputs() {
        $$('[data-file-input]').forEach((input) => {
            input.addEventListener('change', () => {
                const form = input.closest('form');
                const label = form ? $('[data-file-name]', form) : null;
                if (!label) return;
                label.textContent = input.files && input.files.length
                    ? input.files[0].name
                    : (label.dataset.labelEmpty || 'No file chosen');
            });
        });
    }

    function initResendButton() {
        const button = $('[data-resend-btn]');
        if (!button) return;
        const label = $('[data-resend-label]', button);
        const waitTemplate = button.dataset.labelWait || 'Resend in __SECONDS__s';
        const readyLabel = button.dataset.labelReady || 'Resend code';
        let remaining = Math.max(0, parseInt(button.dataset.wait || '0', 10) || 0);

        const render = () => {
            if (!label) return;
            label.textContent = remaining > 0 ? waitTemplate.replace('__SECONDS__', String(remaining)) : readyLabel;
            button.disabled = remaining > 0;
        };

        render();
        if (remaining <= 0) return;
        const timer = window.setInterval(() => {
            remaining -= 1;
            render();
            if (remaining <= 0) window.clearInterval(timer);
        }, 1000);
    }

    function initCodeInput() {
        const input = $('[data-code-input]');
        if (!input) return;
        input.addEventListener('input', () => {
            const digits = input.value.replace(/\D+/g, '').slice(0, 6);
            if (input.value !== digits) input.value = digits;
        });
        $$('[data-fill-code]').forEach((button) => {
            button.addEventListener('click', () => {
                input.value = (button.dataset.fillCode || '').replace(/\D+/g, '').slice(0, 6);
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.focus();
                input.setSelectionRange(input.value.length, input.value.length);
            });
        });
    }

    /* ------------------------------------------------------- Document editor */
    function initDocumentForm() {
        const form = $('[data-doc-form]');
        if (!form) return;
        const tbody = $('[data-items-body]', form);
        const template = document.getElementById('item-row-template');
        if (!tbody || !template) return;

        const symbol = form.dataset.currencySymbol || '$';
        const discountInput = $('[data-discount]', form);
        const outSubtotal = $('[data-summary-subtotal]', form);
        const outTax = $('[data-summary-tax]', form);
        const outTotal = $('[data-summary-total]', form);
        const numberFormat = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        const round2 = (value) => Math.round((value + Number.EPSILON) * 100) / 100;
        const formatMoney = (value) => symbol + numberFormat.format(Number.isFinite(value) ? value : 0);
        const rows = () => $$('tr.item-row', tbody);
        const numeric = (input) => {
            const value = parseFloat(input && input.value !== '' ? input.value : '0');
            return Number.isFinite(value) ? value : 0;
        };

        const updateRemoveButtons = () => {
            const allRows = rows();
            allRows.forEach((row) => {
                const button = $('[data-remove-item]', row);
                if (button) button.disabled = allRows.length <= 1;
            });
        };

        const recalc = () => {
            let subtotal = 0;
            let tax = 0;
            rows().forEach((row) => {
                const quantity = Math.max(0, numeric($('[data-qty]', row)));
                const price = Math.max(0, numeric($('[data-price]', row)));
                const rate = Math.min(100, Math.max(0, numeric($('[data-tax]', row))));
                const line = round2(quantity * price);
                subtotal += line;
                tax += round2(line * rate / 100);
                const lineOutput = $('[data-line-total]', row);
                if (lineOutput) lineOutput.textContent = formatMoney(line);
            });
            subtotal = round2(subtotal);
            tax = round2(tax);
            const rawDiscount = discountInput ? Math.max(0, numeric(discountInput)) : 0;
            const effectiveDiscount = Math.min(rawDiscount, subtotal);
            const total = round2(subtotal + tax - effectiveDiscount);

            if (outSubtotal) outSubtotal.textContent = formatMoney(subtotal);
            if (outTax) outTax.textContent = formatMoney(tax);
            if (outTotal) outTotal.textContent = formatMoney(total);
            updateRemoveButtons();
        };

        const addRow = () => {
            const fragment = template.content.cloneNode(true);
            tbody.appendChild(fragment);
            const newRow = tbody.lastElementChild;
            recalc();
            const description = newRow ? $('[data-desc]', newRow) : null;
            if (description) {
                description.focus({ preventScroll: true });
                try {
                    newRow.scrollIntoView({ block: 'nearest', behavior: reduceMotion ? 'auto' : 'smooth' });
                } catch (error) {
                    newRow.scrollIntoView(false);
                }
            }
        };

        $$('[data-add-item]', form).forEach((button) => {
            button.addEventListener('click', addRow);
        });

        tbody.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-remove-item]');
            if (!remove) return;
            const row = remove.closest('tr.item-row');
            if (!row || rows().length <= 1) return;
            row.remove();
            recalc();
        });

        tbody.addEventListener('input', recalc);
        if (discountInput) discountInput.addEventListener('input', recalc);
        form.addEventListener('submit', () => {
            // Keep the displayed totals in sync with what the server will validate.
            recalc();
        });

        recalc();
    }

    /* --------------------------------------------------------- Payment dialog */
    function initPaymentDialog() {
        const dialog = $('[data-payment-dialog]');
        if (!dialog) return;
        const openers = $$('[data-open-payment]');
        if (typeof dialog.showModal !== 'function') {
            if (openers.length) window.location.hash = '';
            return;
        }

        openers.forEach((button) => {
            button.addEventListener('click', () => {
                if (dialog.open) return;
                dialog.showModal();
                const amount = $('[data-payment-amount]', dialog);
                window.setTimeout(() => {
                    if (amount) {
                        amount.focus();
                        amount.select();
                    }
                }, 30);
            });
        });

        $$('[data-close-dialog]', dialog).forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    }

    /* --------------------------------------------------- Copy / print / misc */
    function fallbackCopy(value) {
        const helper = document.createElement('textarea');
        helper.value = value;
        helper.setAttribute('readonly', '');
        helper.style.position = 'fixed';
        helper.style.top = '0';
        helper.style.left = '-9999px';
        document.body.appendChild(helper);
        helper.select();
        let copied = false;
        try {
            copied = document.execCommand('copy');
        } catch (error) {
            copied = false;
        }
        helper.remove();
        return copied;
    }

    function initCopyButtons() {
        $$('[data-copy]').forEach((button) => {
            button.addEventListener('click', async () => {
                const value = button.dataset.copyValue || '';
                if (!value) return;
                let copied = false;

                if (navigator.clipboard && window.isSecureContext) {
                    try {
                        await navigator.clipboard.writeText(value);
                        copied = true;
                    } catch (error) {
                        copied = false;
                    }
                }
                if (!copied) copied = fallbackCopy(value);

                const label = $('span', button);
                const original = label ? label.textContent : '';
                const copiedLabel = button.dataset.labelCopied || 'Copied';
                const copiedToast = button.dataset.toastCopied || 'Share link copied to clipboard.';
                const failedToast = button.dataset.toastFailed || 'Could not copy automatically. The link is selected — press Ctrl+C to copy it.';
                if (copied) {
                    if (label) label.textContent = copiedLabel;
                    button.classList.add('is-copied');
                    showToast(copiedToast, 'success');
                    window.setTimeout(() => {
                        if (label) label.textContent = original;
                        button.classList.remove('is-copied');
                    }, 2000);
                } else {
                    const input = button.closest('.share-link-row')?.querySelector('[data-share-input]');
                    if (input) {
                        input.focus();
                        input.select();
                    }
                    showToast(failedToast, 'warning');
                }
            });
        });
    }

    function initPrintButtons() {
        $$('[data-print]').forEach((button) => {
            button.addEventListener('click', () => window.print());
        });
    }

    function initGoBackButtons() {
        $$('[data-go-back]').forEach((button) => {
            button.addEventListener('click', () => {
                if (window.history.length > 1) {
                    window.history.back();
                } else {
                    window.location.href = button.dataset.fallback || '/';
                }
            });
        });
    }

    function init() {
        initToasts();
        initDropdowns();
        initSidebar();
        initConfirms();
        initAutoSubmit();
        initFileInputs();
        initResendButton();
        initCodeInput();
        initDocumentForm();
        initPaymentDialog();
        initCopyButtons();
        initPrintButtons();
        initGoBackButtons();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
