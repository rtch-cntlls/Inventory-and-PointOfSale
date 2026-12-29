(function () {
    // Track in-flight delete submissions per form to prevent duplicate POSTs on rapid clicks.
    const submittingForms = new WeakSet();

    // Submit the delete form using the native prototype so a child input named "submit" cannot shadow it.
    function submitDeleteForm(form, triggerBtn) {
        if (!form || submittingForms.has(form)) {
            return;
        }

        submittingForms.add(form);
        if (triggerBtn) {
            triggerBtn.disabled = true;
        }

        HTMLFormElement.prototype.submit.call(form);
    }

    // Delegate clicks from both desktop and mobile category delete buttons.
    document.addEventListener('click', function (event) {
        const deleteBtn = event.target.closest('.js-delete-category');
        if (!deleteBtn || deleteBtn.disabled) {
            return;
        }

        const form = deleteBtn.closest('.js-category-delete-form');
        if (!form || submittingForms.has(form)) {
            return;
        }

        // Prevent accidental submission if the button is ever changed to type="submit".
        event.preventDefault();

        const categoryName = (deleteBtn.getAttribute('data-category-name') || '').trim();
        const label        = categoryName ? ` "${categoryName}"` : '';
        const message      = `Remove${label}? Linked products will become uncategorized.`;

        // Fallback to native confirm when SweetAlert2 is unavailable.
        if (typeof Swal === 'undefined') {
            if (window.confirm(message)) {
                submitDeleteForm(form, deleteBtn);
            }
            return;
        }

        // Open confirmation dialog styled to match the portal's clean SaaS surfaces.
        Swal.fire({
            title: 'Delete Category?',
            text: message,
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
                submitDeleteForm(form, deleteBtn);
            }
        });
    });
})();
