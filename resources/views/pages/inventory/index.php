<?php include_once __DIR__ . '/../../partials/inventory-nav.php'; ?>
<?php include_once __DIR__ . '/../../pages/inventory/filter.php'; ?>

<div class="card border border-subtle rounded-3 bg-white overflow-hidden">
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height: 65vh;">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                <thead class="bg-light text-uppercase text-muted sticky-top border-bottom" style="font-size: 0.7rem; letter-spacing: 0.03em; z-index: 10;">
                    <tr>
                        <th class="py-3 px-4 fw-semibold">SKU / ID</th>
                        <th class="py-3 fw-semibold">Product Name</th>
                        <th class="py-3 fw-semibold">Category</th>
                        <th class="py-3 fw-semibold">Unit Price</th>
                        <th class="py-3 text-center fw-semibold">Stock</th>
                        <th class="py-3 text-center fw-semibold">Status</th>
                        <th class="py-3 text-end px-4 fw-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($products)): ?>
                        <?php $rowNumber = 1001; foreach ($products as $row): ?>
                            <?php 
                                $isOut = ($row['Stock'] <= 0);
                                $statusClass = $isOut ? 'bg-danger-subtle text-danger border-danger-subtle' : 'bg-success-subtle text-success border-success-subtle';
                                $statusIcon = $isOut ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill';
                                $statusText = $isOut ? 'Out of Stock' : 'Active Stock';
                            ?>
                            <tr>
                                <td class="px-4 fw-medium text-muted font-monospace" style="font-size: 0.8125rem;">PD<?= $rowNumber++ ?></td>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($row['Name']) ?></td>
                                <td>
                                    <span class="badge bg-light text-secondary border border-subtle fw-normal px-2 py-1">
                                        <?= htmlspecialchars($row['Category']) ?>
                                    </span>
                                </td>
                                <td class="text-dark fw-semibold">₱<?= number_format($row['Price'], 2) ?></td>
                                <td class="text-center fw-bold text-dark"><?= htmlspecialchars($row['Stock']) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $statusClass ?> border px-2 py-2 rounded-pill d-inline-flex align-items-center gap-1" style="font-size: 0.725rem;">
                                        <i class="bi <?= $statusIcon ?>" style="font-size: 0.65rem;"></i> <?= $statusText ?>
                                    </span>
                                </td>
                                <td class="text-end px-4">
                                    <div class="d-inline-flex gap-1">
                                        <a href="/inventory?id=<?= $row['Product_ID'] ?>&action=productModal" class="btn btn-sm btn-light border border-subtle text-dark px-2 py-1 d-inline-flex align-items-center gap-1 fw-medium" title="Replenish Stock">
                                            <i class="bi bi-plus-lg text-success"></i> Stock
                                        </a>
                                        <a href="/inventory?id=<?= $row['Product_ID'] ?>&action=delete" class="btn btn-sm btn-light border border-subtle text-danger px-2 py-1" onclick="return confirm('Are you sure you want to delete this product?');" title="Delete Product">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <div class="py-4">
                                    <i class="bi bi-search fs-2 text-muted opacity-50 mb-2 d-block"></i>
                                    <h6 class="fw-semibold text-dark mb-1">No products found</h6>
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

<?php if ($product !== null): ?>
<div class="modal fade show d-block" tabindex="-1" style="background: rgba(9, 9, 11, 0.4); backdrop-filter: blur(4px);">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border border-subtle shadow-lg rounded-3 bg-white">
            <form action="/inventory" method="POST">
                <div class="modal-header border-bottom border-subtle py-3 px-4">
                    <h5 class="fw-semibold text-dark fs-6 mb-0">Stock Details & Replenishment</h5>
                    <a href="/inventory" class="btn-close shadow-none"></a>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($product['Product_ID']) ?>">
                    <input type="hidden" name="price" value="<?= htmlspecialchars($product['Product_Price']) ?>">
                    <input type="hidden" name="cost" value="<?= htmlspecialchars($product['Cost_Price']) ?>">
                    <input type="hidden" name="stock" value="<?= htmlspecialchars($product['Product_Stock']) ?>">

                    <div class="mb-3">
                        <label class="form-label small fw-medium text-muted">Product Name</label>
                        <input type="text" class="form-control bg-light border-subtle" value="<?= htmlspecialchars($product['Product_Name']) ?>" readonly>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-medium text-muted">Current Stock</label>
                            <input type="text" class="form-control bg-light border-subtle fw-semibold" value="<?= htmlspecialchars($product['Product_Stock']) ?>" readonly>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-medium text-muted">On Credit / Debt</label>
                            <input type="text" class="form-control bg-light border-subtle fw-semibold" value="<?= htmlspecialchars($debt) ?>" readonly>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-medium text-muted">Total Units Sold</label>
                        <input type="text" class="form-control bg-light border-subtle" value="<?= htmlspecialchars($sold) ?>" readonly>
                    </div>

                    <div class="p-3 bg-light rounded-3 border border-subtle">
                        <label class="form-label fw-semibold text-dark small mb-1">Add New Stock Quantity</label>
                        <p class="text-muted small mb-2" style="font-size: 0.775rem;">Enter the amount of units you want to add to the existing inventory count.</p>
                        <input type="number" name="newStock" class="form-control bg-white border-subtle shadow-none" placeholder="e.g. 50" min="1" required autofocus>
                    </div>
                </div>
                <div class="modal-footer border-top border-subtle py-3 px-4">
                    <a href="/inventory" class="btn btn-light border border-subtle text-dark fw-medium px-4 py-2 rounded-3" style="font-size: 0.875rem;">Cancel</a>
                    <button type="submit" name="update" class="btn btn-dark fw-medium px-4 py-2 rounded-3" style="font-size: 0.875rem;">Save Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($showModal): ?>
<div class="modal fade show d-block" tabindex="-1" style="background: rgba(9, 9, 11, 0.4); backdrop-filter: blur(4px);">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border border-subtle shadow-lg rounded-3 text-center p-4 bg-white">
            <div class="text-danger fs-2 mb-2"><i class="bi bi-exclamation-circle"></i></div>
            <h5 class="fw-semibold text-dark fs-6 mb-1">Invalid Input</h5>
            <p class="text-muted small mb-3" style="font-size: 0.8125rem;">Please enter a valid numeric stock quantity.</p>
            <a href="/inventory" class="btn btn-dark w-100 rounded-3 py-2 fw-medium" style="font-size: 0.875rem;">Close</a>
        </div>
    </div>
</div>
<?php endif; ?>