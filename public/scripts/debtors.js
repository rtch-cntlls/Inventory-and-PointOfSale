(function () {
    // Format numbers as Philippine Peso strings for modals, prompts, and alerts.
    function formatPeso(amount) {
        return '₱' + Number(amount || 0).toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    // Escape untrusted text before injecting into HTML strings.
    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = String(value ?? '');
        return div.innerHTML;
    }

    // Build and submit a hidden POST form for CSRF-protected debt mutations.
    function submitDebtForm(fields) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/debtors';

        Object.entries(fields).forEach(function ([name, value]) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = String(value);
            form.appendChild(input);
        });

        document.body.appendChild(form);
        HTMLFormElement.prototype.submit.call(form);
    }

    // Guard against floating-point rounding drift when checking max balance.
    function roundCents(value) {
        return Math.round((Number(value) + Number.EPSILON) * 100) / 100;
    }

    document.addEventListener('click', function (event) {
        // 1. Line-item breakdown modal (synced with items_modal.php).
        const itemsBtn = event.target.closest('.js-view-debt-items');
        if (itemsBtn) {
            const customer = itemsBtn.getAttribute('data-customer') || 'Customer';
            const receipt  = itemsBtn.getAttribute('data-receipt') || '';
            let items = [];
            try {
                items = JSON.parse(itemsBtn.getAttribute('data-items') || '[]');
            } catch (e) {
                items = [];
            }

            const list       = Array.isArray(items) ? items : [];
            const titleEl    = document.getElementById('debtItemsTitle');
            const badgeEl    = document.getElementById('debtItemsBadge');
            const subtitleEl = document.getElementById('debtItemsSubtitle');
            const bodyEl     = document.getElementById('debtItemsBody');
            const subtotalEl = document.getElementById('debtItemsSubtotal');

            if (titleEl) titleEl.textContent = customer;
            if (subtitleEl) subtitleEl.textContent = receipt ? 'Receipt #' + receipt : 'Credit line items';
            if (badgeEl) badgeEl.textContent = list.length + (list.length === 1 ? ' item' : ' items');

            let subtotal = 0;
            if (bodyEl) {
                if (list.length === 0) {
                    bodyEl.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4 small">No line items recorded.</td></tr>';
                } else {
                    bodyEl.innerHTML = list.map(function (item) {
                        const qty       = Number(item.qty || 0);
                        const unitPrice = Number(item.unit_price || 0);
                        const lineTotal = Number(item.line_total || (qty * unitPrice));
                        subtotal += lineTotal;

                        const skuHtml = item.sku
                            ? '<div class="small text-muted tabular-nums">' + escapeHtml(item.sku) + '</div>'
                            : '';

                        return (
                            '<tr>' +
                                '<td class="ps-4 py-2.5">' +
                                    '<div class="fw-medium text-dark">' + escapeHtml(item.product_name || 'Product') + '</div>' +
                                    skuHtml +
                                '</td>' +
                                '<td class="py-2.5 text-end tabular-nums text-secondary">' + escapeHtml(qty) + '</td>' +
                                '<td class="py-2.5 text-end tabular-nums text-secondary">' + formatPeso(unitPrice) + '</td>' +
                                '<td class="pe-4 py-2.5 text-end tabular-nums fw-semibold text-dark">' + formatPeso(lineTotal) + '</td>' +
                            '</tr>'
                        );
                    }).join('');
                }
            }

            if (subtotalEl) subtotalEl.textContent = formatPeso(subtotal);

            const modalEl = document.getElementById('debtItemsModal');
            if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
            return;
        }

        // 2. Partial or full payment modal (synced with payment_modal.php).
        const payBtn = event.target.closest('.js-pay-debt');
        if (payBtn) {
            const debtId   = payBtn.getAttribute('data-debt-id') || '';
            const customer = payBtn.getAttribute('data-customer') || 'Customer';
            const balance  = roundCents(parseFloat(payBtn.getAttribute('data-balance') || '0'));
            const csrf     = payBtn.getAttribute('data-csrf') || '';

            if (!debtId || !csrf || balance <= 0) return;

            const modalEl = document.getElementById('debtPaymentModal');
            const formEl  = document.getElementById('debtPaymentForm');

            if (!modalEl || !formEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
                const raw = window.prompt(`Enter payment for ${customer} (Balance: ${formatPeso(balance)}):`, balance.toFixed(2));
                const amount = roundCents(parseFloat(raw || '0'));
                if (Number.isFinite(amount) && amount > 0 && amount <= balance) {
                    submitDebtForm({
                        csrf_token: csrf,
                        action: 'record_payment',
                        debt_id: debtId,
                        payment_amount: amount.toFixed(2)
                    });
                }
                return;
            }

            const csrfEl    = document.getElementById('debtPaymentCsrf');
            const idEl      = document.getElementById('debtPaymentId');
            const custEl    = document.getElementById('debtPaymentCustomer');
            const balTextEl = document.getElementById('debtPaymentBalanceText');
            const amtEl     = document.getElementById('debtPaymentAmount');
            const maxBtn    = document.getElementById('debtPaymentMaxBtn');
            const errEl     = document.getElementById('debtPaymentError');

            if (csrfEl) csrfEl.value = csrf;
            if (idEl) idEl.value = debtId;
            if (custEl) custEl.textContent = customer;
            if (balTextEl) balTextEl.textContent = formatPeso(balance);
            if (errEl) {
                errEl.textContent = '';
                errEl.classList.add('d-none');
            }
            if (amtEl) {
                amtEl.max = balance.toFixed(2);
                amtEl.value = balance.toFixed(2);
            }

            if (maxBtn && amtEl) {
                maxBtn.onclick = function () {
                    amtEl.value = balance.toFixed(2);
                    if (errEl) errEl.classList.add('d-none');
                };
            }

            formEl.onsubmit = function (e) {
                const amount = roundCents(parseFloat(amtEl ? amtEl.value : '0'));
                if (!Number.isFinite(amount) || amount <= 0 || amount > balance) {
                    e.preventDefault();
                    if (errEl) {
                        errEl.textContent = `Enter an amount between ₱0.01 and ${formatPeso(balance)}.`;
                        errEl.classList.remove('d-none');
                    }
                }
            };

            const instance = bootstrap.Modal.getOrCreateInstance(modalEl);
            modalEl.addEventListener('shown.bs.modal', function onShown() {
                modalEl.removeEventListener('shown.bs.modal', onShown);
                if (amtEl) {
                    amtEl.focus();
                    amtEl.select();
                }
            });
            instance.show();
            return;
        }

        // 3. Full balance settlement confirmation.
        const settleBtn = event.target.closest('.js-settle-debt');
        if (settleBtn) {
            const debtId   = settleBtn.getAttribute('data-debt-id') || '';
            const customer = settleBtn.getAttribute('data-customer') || 'Customer';
            const balance  = roundCents(parseFloat(settleBtn.getAttribute('data-balance') || '0'));
            const csrf     = settleBtn.getAttribute('data-csrf') || '';

            if (!debtId || !csrf || balance <= 0) return;

            const message = `Mark ${customer}'s remaining balance of ${formatPeso(balance)} as paid in full?`;

            if (typeof Swal === 'undefined') {
                if (window.confirm(message)) {
                    submitDebtForm({ csrf_token: csrf, action: 'mark_paid', debt_id: debtId });
                }
                return;
            }

            Swal.fire({
                title: 'Settle Balance?',
                text: message,
                showCancelButton: true,
                buttonsStyling: false,
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Mark as paid',
                customClass: {
                    popup: 'rounded-4 border shadow-lg p-4 text-start',
                    title: 'fs-5 fw-semibold text-dark text-start p-0 mb-2',
                    htmlContainer: 'small text-secondary text-start m-0 mb-4 p-0',
                    actions: 'w-100 d-flex flex-row-reverse justify-content-start gap-2 m-0',
                    cancelButton: 'btn filter-trigger btn-sm px-3 py-2 rounded-3 fw-medium',
                    confirmButton: 'btn btn-success btn-sm px-4 py-2 rounded-3 fw-medium'
                }
            }).then(function (result) {
                if (result.isConfirmed) {
                    submitDebtForm({ csrf_token: csrf, action: 'mark_paid', debt_id: debtId });
                }
            });
        }
    });
})();
