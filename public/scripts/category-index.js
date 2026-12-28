(function () {
    document.addEventListener('click', function (event) {
        const deleteBtn = event.target.closest('.js-delete-category');
        if (!deleteBtn) {
            return;
        }

        const form = deleteBtn.closest('.js-category-delete-form');
        if (!form) {
            return;
        }

        const categoryName = deleteBtn.getAttribute('data-category-name') || '';
        const label = categoryName ? ` "${categoryName}"` : '';

        if (typeof Swal === 'undefined') {
            form.submit();
            return;
        }

        Swal.fire({
            title: 'Delete Category?',
            text: `Remove${label}? Linked products will become uncategorized.`,
            showCancelButton: true,
            buttonsStyling: false,
            cancelButtonText: 'Cancel',
            confirmButtonText: 'Delete category',
            customClass: {
                popup: 'rounded-4 border shadow-lg p-4 text-start',
                title: 'fs-5 fw-semibold text-dark text-start p-0 mb-2',
                htmlContainer: 'small text-secondary text-start m-0 mb-4 p-0',
                actions: 'w-100 d-flex flex-row-reverse justify-content-start gap-2 m-0',
                cancelButton: 'btn filter-trigger btn-sm px-3 py-2 rounded-3 fw-medium',
                confirmButton: 'btn btn-danger btn-sm px-4 py-2 rounded-3 fw-medium'
            }
        }).then(function (result) {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
})();
