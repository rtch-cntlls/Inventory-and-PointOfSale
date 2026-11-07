<?php if ($product !== null): ?>
<div class="modal fade show d-block" tabindex="-1" style="background: rgba(9, 9, 11, 0.45); backdrop-filter: blur(6px); z-index: 1050;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border border-subtle shadow-xl rounded-3 bg-white overflow-hidden">
            <form action="/inventory" method="POST" id="stockForm">
                <input type="hidden" name="update" value="1">
                <div class="modal-header border-bottom border-subtle py-3 px-4 bg-white d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-3 border border-subtle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                            <i class="bi bi-box-seam text-dark" style="font-size: 0.875rem;"></i>
                        </div>
                        <div>
                            <h5 class="fw-semibold text-dark fs-6 m-0">Stock Replenishment</h5>
                            <span class="text-muted m-0" style="font-size: 0.725rem;">Update and add inventory units</span>
                        </div>
                    </div>
                    <a href="/inventory" class="btn btn-sm btn-light border border-subtle text-secondary rounded-circle p-1 d-flex align-items-center justify-content-center shadow-none text-decoration-none" style="width: 28px; height: 28px;" title="Close">
                        <i class="bi bi-x-lg" style="font-size: 0.75rem;"></i>
                    </a>
                </div>

                <div class="modal-body p-4">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($product['Product_ID']) ?>">
                    <input type="hidden" name="price" value="<?= htmlspecialchars($product['Product_Price']) ?>">
                    <input type="hidden" name="cost" value="<?= htmlspecialchars($product['Cost_Price']) ?>">
                    <input type="hidden" name="stock" value="<?= htmlspecialchars($product['Product_Stock']) ?>">

                    <div class="mb-3">
                        <label class="form-label small fw-medium text-muted mb-1">Product Name</label>
                        <input type="text" class="form-control border-subtle text-dark fw-semibold" value="<?= htmlspecialchars($product['Product_Name']) ?>" readonly style="font-size: 0.875rem;">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-medium text-muted mb-1">Current Stock</label>
                            <div class="input-group">
                                <span class="input-group-text border-subtle text-muted px-2" style="font-size: 0.8rem;"><i class="bi bi-layers"></i></span>
                                <input type="text" class="form-control border-subtle text-dark fw-semibold" value="<?= htmlspecialchars($product['Product_Stock']) ?>" readonly style="font-size: 0.875rem;">
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-medium text-muted mb-1">On Credit / Debt</label>
                            <div class="input-group">
                                <span class="input-group-text border-subtle text-muted px-2" style="font-size: 0.8rem;"><i class="bi bi-credit-card"></i></span>
                                <input type="text" class="form-control border-subtle text-dark fw-semibold" value="<?= htmlspecialchars($debt) ?>" readonly style="font-size: 0.875rem;">
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-medium text-muted mb-1">Total Units Sold</label>
                        <input type="text" class="form-control border-subtle text-secondary shadow-none" value="<?= htmlspecialchars($sold) ?> units" readonly style="font-size: 0.875rem;">
                    </div>

                    <div class="p-3 rounded-3 border border-subtle">
                        <label class="form-label fw-semibold text-dark small mb-1">Add New Stock Quantity</label>
                        <p class="text-muted small mb-2" style="font-size: 0.775rem;">Specify the amount of units to increment into current inventory.</p>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-subtle text-muted px-3"><i class="bi bi-plus-lg"></i></span>
                            <input type="number" name="newStock" id="newStockInput" class="form-control bg-white border-subtle fw-semibold text-dark" placeholder="e.g. 50" min="1" required autofocus style="font-size: 0.9375rem;">
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top border-subtle py-3 px-4 bg-white">
                    <a href="/inventory" class="btn  text-dark fw-medium px-4 py-1 rounded-2" style="font-size: 0.875rem;">Cancel</a>
                    <button type="button" onclick="confirmStockUpdate()" class="btn btn-secondary fw-medium px-4 py-1 rounded-2 d-inline-flex align-items-center gap-2" style="font-size: 0.875rem;">
                        <i class="bi bi-check-lg"></i> Save Stock
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    function confirmStockUpdate() {
        const val = document.getElementById('newStockInput').value.trim();
        if (val === '' || isNaN(val) || parseInt(val) < 1) {
            Swal.fire({
                title: 'Invalid Input',
                text: 'Please enter a valid numeric stock quantity greater than 0.',
                showConfirmButton: true,
                confirmButtonText: 'Got it',
                confirmButtonColor: '#09090b',
                buttonsStyling: false,
                customClass: {
                    popup: 'rounded-2 shadow-lg border border-subtle p-4 text-start',
                    title: 'fs-4 fw-bold text-dark text-start p-0 mb-1',
                    htmlContainer: 'small text-dark text-start m-0 mb-3 p-0 py-3',
                    actions: 'w-100 justify-content-end m-0',
                    confirmButton: 'btn btn-secondary btn-sm px-3 py-2 rounded-2 fw-medium'
                }
            });
            return;
        }

        Swal.fire({
            title: 'Confirm Replenishment',
            text: `Are you sure you want to add ${val} units to this product?`,
            showCancelButton: true,
            buttonsStyling: false,
            cancelButtonText: 'Cancel',
            confirmButtonText: 'Yes, save stock',
            customClass: {
                popup: 'rounded-3 shadow-lg border border-subtle p-4 text-start',
                title: 'fs-4 fw-bold text-dark text-start p-0 mb-1',
                htmlContainer: 'small text-dark text-start m-0 mb-4 p-0 py-3',
                actions: 'w-100 d-flex flex-row-reverse justify-content-start gap-2 m-0',
                cancelButton: 'btn btn-sm px-3 py-2 rounded-2 fw-medium text-dark shadow-none',
                confirmButton: 'btn btn-secondary btn-sm px-3 py-2 rounded-2 fw-medium shadow-none',
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('stockForm').submit();
            }
        });
    }
</script>