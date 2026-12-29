(function () {
    // Cache the create form; exit safely when not on the create page.
    const form = document.getElementById('createProductForm');
    if (!form) {
        return;
    }

    // Cache pricing inputs and preview elements.
    const costInput    = document.getElementById('costPrice');
    const priceInput   = document.getElementById('sellingPrice');
    const stockInput   = document.getElementById('initialStock');
    const taxInput     = document.getElementById('taxRate');
    const marginEl     = document.getElementById('previewMargin');
    const markupEl     = document.getElementById('previewMarkup');
    const taxEl        = document.getElementById('previewTax');
    const stockValueEl = document.getElementById('previewStockValue');
    const submitBtn    = document.getElementById('saveProductBtn');

    // Cache media upload controls.
    const fileInput       = document.getElementById('productImage');
    const fileLabel       = document.getElementById('uploadFileLabel');
    const previewImg      = document.getElementById('uploadPreviewImg');
    const placeholderIcon = document.getElementById('uploadPlaceholderIcon');

    // Allowed image MIME types matching server-side finfo validation.
    const allowedMimeTypes = new Set([
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif'
    ]);
    const maxFileBytes = 5 * 1024 * 1024; // 5 MB client-side guard

    let isSubmitting = false;

    // Format currency values in Philippine Peso.
    function formatPeso(amount) {
        return '₱' + amount.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    // Recompute unit margin, markup percentage, unit tax, and initial stock value.
    function updatePricingSummary() {
        const cost    = parseFloat(costInput?.value || '0') || 0;
        const price   = parseFloat(priceInput?.value || '0') || 0;
        const stock   = Math.max(0, parseInt(stockInput?.value || '0', 10) || 0);
        const taxRate = Math.max(0, parseFloat(taxInput?.value || '0') || 0);

        const margin  = price - cost;
        const markup  = cost > 0 ? ((margin / cost) * 100) : 0;
        const unitTax = price * (taxRate / 100);
        const value   = price * stock;

        if (marginEl) {
            marginEl.textContent = formatPeso(margin);
            marginEl.classList.toggle('text-success', margin > 0);
            marginEl.classList.toggle('text-danger', margin < 0);
        }

        if (markupEl) {
            const sign = markup > 0 ? '+' : '';
            markupEl.textContent = `${sign}${markup.toFixed(1)}%`;
        }

        if (taxEl) {
            taxEl.textContent = formatPeso(unitTax);
        }

        if (stockValueEl) {
            stockValueEl.textContent = formatPeso(value);
        }
    }

    // Reset the media preview back to the placeholder state.
    function resetUploadPreview(message) {
        if (fileInput) {
            fileInput.value = '';
        }
        if (fileLabel) {
            fileLabel.textContent = message || 'Click to upload an image';
        }
        if (previewImg) {
            previewImg.src = '';
            previewImg.classList.add('d-none');
        }
        if (placeholderIcon) {
            placeholderIcon.classList.remove('d-none');
        }
    }

    // Bind live pricing recalculation.
    [costInput, priceInput, stockInput, taxInput].forEach(function (input) {
        if (input) {
            input.addEventListener('input', updatePricingSummary);
        }
    });

    // Validate selected file type/size and render a local preview.
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            const file = fileInput.files && fileInput.files[0];
            if (!file) {
                resetUploadPreview('Click to upload an image');
                return;
            }

            if (!allowedMimeTypes.has(file.type)) {
                resetUploadPreview('Click to upload an image');
                window.alert('Only JPG, PNG, WEBP, or GIF images are allowed.');
                return;
            }

            if (file.size > maxFileBytes) {
                resetUploadPreview('Click to upload an image');
                window.alert('Image must be 5 MB or smaller.');
                return;
            }

            if (fileLabel) {
                fileLabel.textContent = file.name;
            }

            if (previewImg && placeholderIcon) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    previewImg.src = String(event.target?.result || '');
                    previewImg.classList.remove('d-none');
                    placeholderIcon.classList.add('d-none');
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // Prevent duplicate form submissions while keeping the submit button's name/value intact.
    form.addEventListener('submit', function (event) {
        if (isSubmitting) {
            event.preventDefault();
            return;
        }

        isSubmitting = true;

        if (submitBtn) {
            // Append a hidden marker so `isset($_POST['add'])` stays true even if disabled visually.
            if (!form.querySelector('input[type="hidden"][name="add"]')) {
                const marker = document.createElement('input');
                marker.type = 'hidden';
                marker.name = 'add';
                marker.value = '1';
                form.appendChild(marker);
            }
            submitBtn.disabled = true;
        }
    });

    updatePricingSummary();
})();
