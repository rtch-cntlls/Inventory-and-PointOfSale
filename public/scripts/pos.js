(function () {
    // In-memory cart keyed by product ID.
    const cart = new Map();

    // Cache DOM elements for cart rendering, payment switching, and checkout.
    const itemsEl       = document.getElementById('posCartItems');
    const emptyEl       = document.getElementById('posEmptyCart');
    const countEl       = document.getElementById('posCartCount');
    const totalEl       = document.getElementById('posTotalDisplay');
    const cartJsonEl    = document.getElementById('posCartJson');
    const checkoutBtn   = document.getElementById('posCheckoutBtn');
    const customerWrap  = document.getElementById('posCustomerWrap');
    const customerInput = document.getElementById('posCustomerName');
    const cashWrap      = document.getElementById('posCashWrap');
    const cashInput     = document.getElementById('posCashReceived');
    const changeEl      = document.getElementById('posChangeDue');
    const formEl        = document.getElementById('posCheckoutForm');

    if (!itemsEl || !formEl) {
        return;
    }

    let isSubmitting = false;

    // Format currency values in Philippine Peso.
    function formatPeso(amount) {
        return '₱' + Number(amount || 0).toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    // Escape dynamic strings before injecting into ticket HTML.
    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = String(value);
        return div.innerHTML;
    }

    // Compute rounded order total across all cart items.
    function getTotal() {
        let sum = 0;
        cart.forEach(function (item) {
            sum += item.price * item.qty;
        });
        return Math.round(sum * 100) / 100;
    }

    // Read tendered cash amount safely.
    function getTenderedAmount() {
        const raw = parseFloat(cashInput?.value || '0');
        return Number.isFinite(raw) && raw > 0 ? Math.round(raw * 100) / 100 : 0;
    }

    function isCreditPayment() {
        return Boolean(document.getElementById('payCredit')?.checked);
    }

    // Toggle credit customer vs. cash tender controls.
    function syncPaymentFields() {
        const isCredit = isCreditPayment();
        customerWrap?.classList.toggle('d-none', !isCredit);
        if (customerInput) {
            customerInput.required = isCredit;
            if (!isCredit) {
                customerInput.value = '';
            }
        }
        cashWrap?.classList.toggle('d-none', isCredit);
        if (cashInput && isCredit) {
            cashInput.value = '';
            cashInput.setCustomValidity('');
        }
        updateChange();
    }

    // Recalculate change due for cash orders.
    function updateChange() {
        if (!changeEl) {
            return;
        }
        if (isCreditPayment()) {
            changeEl.textContent = formatPeso(0);
            return;
        }
        const total    = getTotal();
        const received = getTenderedAmount();
        const change   = received > 0 ? Math.max(0, received - total) : 0;
        changeEl.textContent = formatPeso(change);
    }

    // Render cart line items, totals, and serialized JSON payload.
    function renderCart() {
        const entries = Array.from(cart.values());
        let totalQty    = 0;
        let totalAmount = 0;

        entries.forEach(function (item) {
            totalQty    += item.qty;
            totalAmount += item.price * item.qty;
        });

        if (countEl) {
            countEl.textContent = totalQty + (totalQty === 1 ? ' item' : ' items');
        }
        if (totalEl) {
            totalEl.textContent = formatPeso(totalAmount);
        }
        if (cartJsonEl) {
            cartJsonEl.value = JSON.stringify(entries.map(function (item) {
                return { id: item.id, qty: item.qty };
            }));
        }
        if (checkoutBtn) {
            checkoutBtn.disabled = entries.length === 0 || isSubmitting;
        }

        if (entries.length === 0) {
            itemsEl.innerHTML = '';
            if (emptyEl) {
                itemsEl.appendChild(emptyEl);
                emptyEl.classList.remove('d-none');
            }
            updateChange();
            return;
        }

        emptyEl?.classList.add('d-none');

        itemsEl.innerHTML = entries.map(function (item) {
            return (
                '<div class="pos-ticket-row" data-id="' + item.id + '">' +
                    '<img src="' + escapeHtml(item.image) + '" alt="' + escapeHtml(item.name) + '" class="pos-ticket-thumb">' +
                    '<div class="min-w-0 flex-grow-1">' +
                        '<div class="fw-medium text-dark small text-truncate">' + escapeHtml(item.name) + '</div>' +
                        '<div class="text-muted small tabular-nums">' + formatPeso(item.price) + '</div>' +
                        '<div class="d-flex align-items-center justify-content-between gap-2 mt-1">' +
                            '<div class="pos-qty-step">' +
                                '<button type="button" class="js-pos-dec" aria-label="Decrease">−</button>' +
                                '<span class="tabular-nums">' + item.qty + '</span>' +
                                '<button type="button" class="js-pos-inc" aria-label="Increase">+</button>' +
                            '</div>' +
                            '<span class="fw-semibold text-dark small tabular-nums">' + formatPeso(item.price * item.qty) + '</span>' +
                        '</div>' +
                    '</div>' +
                    '<button type="button" class="btn btn-sm border-0 text-muted p-0 align-self-start js-pos-remove" aria-label="Remove">' +
                        '<i class="bi bi-x"></i>' +
                    '</button>' +
                '</div>'
            );
        }).join('');

        updateChange();
    }

    // Delegated clicks for cash presets, catalog cards, and ticket quantity controls.
    document.addEventListener('click', function (event) {
        const presetBtn = event.target.closest('.js-pos-preset');
        if (presetBtn && cashInput) {
            const total = getTotal();
            if (presetBtn.hasAttribute('data-exact')) {
                cashInput.value = total.toFixed(2);
            } else {
                const addVal  = parseFloat(presetBtn.getAttribute('data-amount') || '0');
                const current = getTenderedAmount();
                cashInput.value = (current + addVal).toFixed(2);
            }
            cashInput.setCustomValidity('');
            updateChange();
            return;
        }

        const addBtn = event.target.closest('.js-pos-add');
        if (addBtn && !addBtn.disabled) {
            const id    = parseInt(addBtn.getAttribute('data-id') || '0', 10);
            const stock = parseInt(addBtn.getAttribute('data-stock') || '0', 10);
            const name  = addBtn.getAttribute('data-name') || 'Product';
            const price = parseFloat(addBtn.getAttribute('data-price') || '0');
            const image = addBtn.getAttribute('data-image') || '';
            if (!id || stock <= 0) {
                return;
            }
            const existing = cart.get(id);
            const nextQty  = Math.min(stock, (existing ? existing.qty : 0) + 1);
            cart.set(id, { id: id, name: name, price: price, stock: stock, image: image, qty: nextQty });
            renderCart();
            return;
        }

        const row = event.target.closest('.pos-ticket-row');
        if (!row) {
            return;
        }
        const id   = parseInt(row.getAttribute('data-id') || '0', 10);
        const item = cart.get(id);
        if (!item) {
            return;
        }

        if (event.target.closest('.js-pos-inc')) {
            item.qty = Math.min(item.stock, item.qty + 1);
            renderCart();
        } else if (event.target.closest('.js-pos-dec')) {
            item.qty -= 1;
            if (item.qty <= 0) {
                cart.delete(id);
            }
            renderCart();
        } else if (event.target.closest('.js-pos-remove')) {
            cart.delete(id);
            renderCart();
        }
    });

    // Clear all cart items and reset cash tender.
    document.querySelector('.js-pos-clear')?.addEventListener('click', function () {
        cart.clear();
        if (cashInput) {
            cashInput.value = '';
            cashInput.setCustomValidity('');
        }
        renderCart();
    });

    document.querySelectorAll('input[name="payment_method"]').forEach(function (radio) {
        radio.addEventListener('change', syncPaymentFields);
    });

    cashInput?.addEventListener('input', function () {
        cashInput.setCustomValidity('');
        updateChange();
    });

    // Validate cart, credit customer, and cash tender before submitting; guard against duplicate POSTs.
    formEl.addEventListener('submit', function (event) {
        if (isSubmitting || cart.size === 0) {
            event.preventDefault();
            return;
        }

        if (isCreditPayment()) {
            if (customerInput && customerInput.value.trim() === '') {
                event.preventDefault();
                customerInput.focus();
            } else {
                isSubmitting = true;
                if (checkoutBtn) {
                    checkoutBtn.disabled = true;
                }
            }
            return;
        }

        const total    = getTotal();
        const tendered = getTenderedAmount();
        if (tendered > 0 && tendered < total) {
            event.preventDefault();
            cashInput?.focus();
            cashInput?.setCustomValidity('Cash received must be at least ' + formatPeso(total));
            cashInput?.reportValidity();
            return;
        }

        cashInput?.setCustomValidity('');
        if (cashInput && tendered === 0) {
            cashInput.value = total.toFixed(2);
        }

        isSubmitting = true;
        if (checkoutBtn) {
            checkoutBtn.disabled = true;
        }
    });

    // Auto-dismiss one-time flash alerts after 4.5 seconds.
    const alertEl = document.querySelector('.js-pos-alert');
    if (alertEl && typeof bootstrap !== 'undefined' && bootstrap.Alert) {
        window.setTimeout(function () {
            bootstrap.Alert.getOrCreateInstance(alertEl).close();
        }, 4500);
    }

    syncPaymentFields();
    renderCart();
})();
