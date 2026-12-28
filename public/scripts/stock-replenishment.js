(function () {
    const backdrop  = document.querySelector('.stock-modal-backdrop');
    const input     = document.getElementById('newStockInput');
    const costInput = document.getElementById('restockCostInput');
    const preview   = document.getElementById('stockPreviewBadge');
    const saveBtn   = document.getElementById('saveStockBtn');
    const form      = document.getElementById('stockForm');

    if (!backdrop || !form) {
        return;
    }

    const baseStock = parseInt(backdrop.getAttribute('data-current-stock') || '0', 10) || 0;
    const unitLabel = (backdrop.getAttribute('data-unit') || 'units').trim() || 'units';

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

    function confirmStockUpdate() {
        const val = input ? input.value.trim() : '';
        const qty = Number(val);

        if (val === '' || !Number.isInteger(qty) || qty < 1) {
            Swal.fire({
                title: 'Invalid Quantity',
                text: 'Enter a whole number greater than 0 to replenish stock.',
                buttonsStyling: false,
                confirmButtonText: 'Got it',
                customClass: {
                    popup: 'rounded-3 border shadow-sm p-4 text-start',
                    title: 'fs-5 fw-semibold text-dark text-start p-0 mb-2',
                    htmlContainer: 'small text-secondary text-start m-0 mb-4 p-0',
                    actions: 'w-100 justify-content-end m-0',
                    confirmButton: 'btn btn-dark btn-sm px-4 py-2 rounded-3 fw-medium'
                }
            });
            return;
        }

        if (costInput) {
            const costVal = costInput.value.trim();
            const costNum = Number(costVal);
            if (costVal === '' || !Number.isFinite(costNum) || costNum < 0) {
                Swal.fire({
                    title: 'Invalid Cost Basis',
                    text: 'Unit cost must be 0.00 or higher.',
                    buttonsStyling: false,
                    confirmButtonText: 'Got it',
                    customClass: {
                        popup: 'rounded-3 border shadow-sm p-4 text-start',
                        title: 'fs-5 fw-semibold text-dark text-start p-0 mb-2',
                        htmlContainer: 'small text-secondary text-start m-0 mb-4 p-0',
                        actions: 'w-100 justify-content-end m-0',
                        confirmButton: 'btn btn-dark btn-sm px-4 py-2 rounded-3 fw-medium'
                    }
                });
                return;
            }
        }

        const costText = costInput && costInput.value.trim() !== ''
            ? ` at ₱${Number(costInput.value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} cost basis`
            : '';

        Swal.fire({
            title: 'Confirm Replenishment',
            text: `Add ${qty.toLocaleString()} ${unitLabel}${costText} to this product's on-hand stock?`,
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
                form.submit();
            }
        });
    }

    if (input) {
        input.addEventListener('input', syncStockPreview);
        syncStockPreview();
    }

    if (saveBtn) {
        saveBtn.addEventListener('click', confirmStockUpdate);
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && document.querySelector('.stock-modal-backdrop')) {
            window.location.href = '/inventory';
        }
    });
})();
