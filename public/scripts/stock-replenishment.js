(function () {
    const backdrop  = document.querySelector('.stock-modal-backdrop');
    const input     = document.getElementById('newStockInput');
    const costInput = document.getElementById('restockCostInput');
    const preview   = document.getElementById('stockPreviewBadge');
    const saveBtn   = document.getElementById('saveStockBtn');
    const form      = document.getElementById('stockForm');

    if (!backdrop || !form || !saveBtn) {
        return;
    }

    const baseStock = parseInt(backdrop.getAttribute('data-current-stock') || '0', 10) || 0;
    const unitLabel = (backdrop.getAttribute('data-unit') || 'units').trim() || 'units';
    const cancelUrl = backdrop.getAttribute('data-cancel-url') || '/inventory';

    let isSubmitting = false;

    function syncStockPreview() {
        if (!input || !preview) {
            return;
        }
        const addQty    = parseInt(input.value, 10);
        const validAdd  = Number.isFinite(addQty) && addQty > 0 ? addQty : 0;
        const nextTotal = baseStock + validAdd;

        preview.textContent = validAdd > 0
            ? `New total: ${nextTotal.toLocaleString()} ${unitLabel} (+${validAdd.toLocaleString()})`
            : `New total: ${baseStock.toLocaleString()} ${unitLabel}`;
    }

    function submitFormOnce() {
        if (isSubmitting) {
            return;
        }
        isSubmitting = true;
        saveBtn.disabled = true;

        // Avoid shadowing native form.submit() if an input is named "submit".
        HTMLFormElement.prototype.submit.call(form);
    }

    function confirmStockUpdate() {
        if (isSubmitting || saveBtn.disabled) {
            return;
        }

        const val = input ? input.value.trim() : '';
        const qty = Number(val);
        if (val === '' || !Number.isInteger(qty) || qty < 1) {
            window.alert('Enter a whole number greater than 0 to replenish stock.');
            return;
        }

        let costText = '';
        if (costInput && costInput.value.trim() !== '') {
            const costNum = Number(costInput.value.trim());
            if (!Number.isFinite(costNum) || costNum < 0) {
                window.alert('Unit cost must be 0.00 or higher.');
                return;
            }
            costText = ` at ₱${costNum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} cost basis`;
        }

        const msg = `Add ${qty.toLocaleString()} ${unitLabel}${costText} to this product's on-hand stock?`;

        if (typeof Swal === 'undefined') {
            if (window.confirm(msg)) {
                submitFormOnce();
            }
            return;
        }

        Swal.fire({
            title: 'Confirm Replenishment',
            text: msg,
            showCancelButton: true,
            buttonsStyling: false,
            cancelButtonText: 'Cancel',
            confirmButtonText: 'Yes, save stock',
            customClass: {
                popup: 'rounded-3 border shadow-sm p-4 text-start',
                title: 'fs-5 fw-semibold text-dark text-start p-0 mb-2',
                htmlContainer: 'small text-secondary text-start m-0 mb-4 p-0',
                actions: 'w-100 d-flex flex-row-reverse justify-content-start gap-2 m-0',
                cancelButton: 'btn filter-trigger btn-sm px-3 py-2 rounded-3 fw-medium',
                confirmButton: 'btn btn-dark btn-sm px-4 py-2 rounded-3 fw-medium'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                submitFormOnce();
            }
        });
    }

    if (input) {
        input.addEventListener('input', syncStockPreview);
        syncStockPreview();
    }

    saveBtn.addEventListener('click', confirmStockUpdate);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && document.querySelector('.stock-modal-backdrop')) {
            window.location.href = cancelUrl;
        }
    });
})();
