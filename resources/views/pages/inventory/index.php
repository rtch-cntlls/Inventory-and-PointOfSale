<?php include_once __DIR__ . '/../../partials/inventory-nav.php'; ?>
<?php include_once __DIR__ . '/../../pages/inventory/includes/filter.php'; ?>

<div class="card border border-light-subtle shadow-sm rounded-3 bg-white overflow-hidden">
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height: 65vh;">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                <thead class="bg-light text-uppercase text-muted sticky-top border-bottom" style="font-size: 0.7rem; letter-spacing: 0.03em; z-index: 10;">
                    <tr>
                        <th class="py-3 px-4 fw-medium">SKU / ID</th>
                        <th class="py-3 fw-medium">Product Name</th>
                        <th class="py-3 fw-medium text-end">Category</th>
                        <th class="py-3 fw-medium text-end">Unit Price</th>
                        <th class="py-3 text-end fw-medium">Stock</th>
                        <th class="py-3 text-center fw-medium">Status</th>
                        <th class="py-3 text-end px-4 fw-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($products)): ?>
                        <?php $rowNumber = 1001; foreach ($products as $row): ?>
                            <?php 
                                $isOut = ($row['Stock'] <= 0);
                                $statusClass = $isOut ? 'bg-danger-subtle text-danger border-danger-subtle' : 'bg-primary-subtle text-primary';
                                $statusIcon = $isOut ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill';
                                $statusText = $isOut ? 'Out of Stock' : 'Active Stock';
                            ?>
                            <tr>
                                <td class="px-4 fw-medium text-muted" style="font-size: 0.8125rem;">PD<?= $rowNumber++ ?></td>
                                <td class="fw-medium text-dark"><?= htmlspecialchars(ucwords(strtolower($row['Name']))) ?></td>
                                <td class="text-end">
                                    <span class="badge bg-light text-dark fw-medium px-2 py-1">
                                        <?= htmlspecialchars($row['Category']) ?>
                                    </span>
                                </td>
                                <td class="text-dark fw-medium text-end">₱<?= number_format($row['Price'], 2) ?></td>
                                <td class="text-end fw-medium text-dark"><?= htmlspecialchars($row['Stock']) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $statusClass ?> fw-medium border px-2 py-1 rounded-pill d-inline-flex align-items-center gap-1" style="font-size: 0.725rem;">
                                        <i class="bi <?= $statusIcon ?>" style="font-size: 0.65rem;"></i> <?= $statusText ?>
                                    </span>
                                </td>
                               <td class="text-end px-4">
                                    <div class="d-inline-flex gap-1">
                                        <a href="/inventory?id=<?= $row['Product_ID'] ?>&action=show" class="btn btn-sm btn-light border border-subtle text-dark px-2 py-1 d-inline-flex align-items-center gap-1 fw-medium" title="Show Details">
                                            <i class="bi bi-eye"></i> <span>Details</span>
                                        </a>
                                        <a href="/inventory?id=<?= $row['Product_ID'] ?>&action=productModal" class="btn btn-sm btn-light border border-subtle text-dark px-2 py-1 d-inline-flex align-items-center gap-1 fw-medium" title="Replenish Stock">
                                            <i class="bi bi-plus-lg"></i> <span class="stock">Add Stock</span>
                                        </a>
                                        <button type="button" onclick="confirmDelete(<?= $row['Product_ID'] ?>)" class="btn btn-sm btn-light border border-subtle text-danger px-2 py-1" title="Delete Product">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <div class="py-4">
                                    <i class="bi bi-search fs-2 text-muted opacity-50 mb-2 d-block"></i>
                                    <h6 class="fw-medium text-dark mb-1">No products found</h6>
                                    <p class="text-muted small mb-0">Try adjusting your search query or category filter.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../pages/inventory/includes/add-stock.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    function confirmDelete(productId) {
        Swal.fire({
            title: 'Delete Product?',
            text: "This action cannot be undone.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#71717a',
            confirmButtonText: 'Yes, delete it'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `/inventory?id=${productId}&action=delete`;
            }
        });
    }

    <?php if ($showModal && $product === null): ?>
    Swal.fire({
        icon: 'error',
        title: 'Invalid Input',
        text: 'Please enter a valid numeric stock quantity.',
        confirmButtonColor: '#09090b'
    });
    <?php endif; ?>
</script>