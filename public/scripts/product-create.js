(function () {
    const form = document.getElementById('createProductForm');
    if (!form) {
        return;
    }

    const costInput       = document.getElementById('costPrice');
    const priceInput      = document.getElementById('sellingPrice');
    const stockInput      = document.getElementById('initialStock');
    const taxInput        = document.getElementById('taxRate');
    const marginEl        = document.getElementById('previewMargin');
    const markupEl        = document.getElementById('previewMarkup');
    const taxEl           = document.getElementById('previewTax');
    const stockValueEl    = document.getElementById('previewStockValue');

    const fileInput       = document.getElementById('productImage');
    const fileLabel       = document.getElementById('uploadFileLabel');
    const previewImg      = document.getElementById('uploadPreviewImg');
    const placeholderIcon = document.getElementById('uploadPlaceholderIcon');

    function formatPeso(amount) {
        return '₱' + amount.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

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

    [costInput, priceInput, stockInput, taxInput].forEach(function (input) {
        if (input) {
            input.addEventListener('input', updatePricingSummary);
        }
    });

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            const file = fileInput.files && fileInput.files[0];
            if (!file) {
                return;
            }

            if (fileLabel) {
                fileLabel.textContent = file.name;
            }

            if (previewImg && placeholderIcon && file.type.startsWith('image/')) {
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

    updatePricingSummary();
})();
