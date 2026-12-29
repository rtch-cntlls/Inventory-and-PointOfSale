(function () {
    // Cache the inventory card flag used when server-side stock validation fails.
    const inventoryCard = document.querySelector('.widget-card[data-invalid-stock]');

    // Initialize Bootstrap dropdowns with viewport boundary and fixed Popper strategy so menus never clip inside tables.
    function initDropdowns() {
        if (typeof bootstrap === 'undefined' || !bootstrap.Dropdown) {
            return;
        }

        document.querySelectorAll('.widget-card [data-bs-toggle="dropdown"]').forEach(function (trigger) {
            bootstrap.Dropdown.getOrCreateInstance(trigger, {
                boundary: 'viewport',
                popperConfig: { strategy: 'fixed' }
            });
        });
    }

    // Submit a CSRF-protected POST delete request (with fallback to GET link if no token is present).
    function submitDelete(productId, csrfToken) {
        if (!csrfToken) {
            window.location.href = `/inventory?id=${encodeURIComponent(productId)}&action=delete`;
            return;
        }

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/inventory';

        const fields = {
            csrf_token: csrfToken,
            delete_product: '1',
            id: String(productId)
        };

        Object.entries(fields).forEach(function ([name, value]) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        });

        document.body.appendChild(form);
        HTMLFormElement.prototype.submit.call(form);
    }

    // Confirm product deletion using SweetAlert2 when available, or native confirm as fallback.
    function confirmDelete(productId, productName, csrfToken) {
        const safeName = productName ? ` "${productName}"` : '';
        const message  = `Remove${safeName} from inventory? This action cannot be undone.`;

        if (typeof Swal === 'undefined') {
            if (window.confirm(message)) {
                submitDelete(productId, csrfToken);
            }
            return;
        }

        Swal.fire({
            title: 'Delete Product?',
            text: message,
            showCancelButton: true,
            buttonsStyling: false,
            cancelButtonText: 'Cancel',
            confirmButtonText: 'Delete product',
            customClass: {
                popup: 'rounded-3 border shadow-sm p-4 text-start',
                title: 'fs-5 fw-semibold text-dark text-start p-0 mb-2',
                htmlContainer: 'small text-secondary text-start m-0 mb-4 p-0',
                actions: 'w-100 d-flex flex-row-reverse justify-content-start gap-2 m-0',
                cancelButton: 'btn filter-trigger btn-sm px-3 py-2 rounded-3 fw-medium',
                confirmButton: 'btn btn-danger btn-sm px-4 py-2 rounded-3 fw-medium'
            }
        }).then(function (result) {
            if (result.isConfirmed) {
                submitDelete(productId, csrfToken);
            }
        });
    }

    // Show a validation alert when the controller re-renders after an invalid restock submission.
    function showInvalidStockAlert() {
        if (!inventoryCard || inventoryCard.getAttribute('data-invalid-stock') !== '1') {
            return;
        }

        if (typeof Swal === 'undefined') {
            return;
        }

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
    }

    // Delegate delete clicks across desktop table rows and mobile cards.
    document.addEventListener('click', function (event) {
        const deleteBtn = event.target.closest('.js-delete-product');
        if (!deleteBtn) {
            return;
        }

        const productId = parseInt(deleteBtn.getAttribute('data-product-id') || '0', 10);
        if (!productId) {
            return;
        }

        const productName = deleteBtn.getAttribute('data-product-name') || '';
        const csrfToken   = deleteBtn.getAttribute('data-csrf-token') || '';
        confirmDelete(productId, productName, csrfToken);
    });

    // Close the edit modal on Escape while preserving active query filters if present.
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            const editBackdrop = document.querySelector('.edit-modal-backdrop');
            if (editBackdrop) {
                window.location.href = editBackdrop.getAttribute('data-cancel-url') || '/inventory';
            }
        }
    });

    // Run initialization immediately if DOM is already ready, or on DOMContentLoaded.
    function onReady() {
        initDropdowns();
        showInvalidStockAlert();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onReady);
    } else {
        onReady();
    }
})();
