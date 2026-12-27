(function () {
    const inventoryCard = document.querySelector('.widget-card[data-invalid-stock]');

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

    function confirmDelete(productId, productName) {
        if (typeof Swal === 'undefined') {
            window.location.href = `/inventory?id=${encodeURIComponent(productId)}&action=delete`;
            return;
        }

        const safeName = productName ? ` "${productName}"` : '';

        Swal.fire({
            title: 'Delete Product?',
            text: `Remove${safeName} from inventory? This action cannot be undone.`,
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
                window.location.href = `/inventory?id=${encodeURIComponent(productId)}&action=delete`;
            }
        });
    }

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
        confirmDelete(productId, productName);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && document.querySelector('.edit-modal-backdrop')) {
            window.location.href = '/inventory';
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        initDropdowns();
        showInvalidStockAlert();
    });
})();
