<?php include_once __DIR__ . '/../../partials/inventory-nav.php'; ?>

<div class="mb-4">
    <a href="/inventory" class="btn btn-sm btn-light border border-subtle text-dark fw-medium rounded-2 px-3 py-1.5 shadow-none d-inline-flex align-items-center gap-1">
        <i class="bi bi-arrow-left"></i> Back to Inventory
    </a>
</div>

<div class="row g-4">
    <!-- Left Column: Product Image & Quick Summary -->
    <div class="col-lg-4">
        <div class="card border border-light-subtle shadow-sm rounded-3 bg-white p-4 text-center">
            <?php 
                $imagePath = (!empty($product['Product_Img']) && file_exists(__DIR__ . '/../../../public/uploads/' . $product['Product_Img'])) 
                    ? '/uploads/' . $product['Product_Img'] 
                    : '/assets/images/placeholder.png'; 
            ?>
            <div class="mb-3 position-relative">
                <img src="<?= htmlspecialchars($imagePath) ?>" alt="Product Image" class="img-fluid rounded-3 border border-light object-fit-cover shadow-xs" style="max-height: 220px; width: 100%;">
            </div>
            <h4 class="fw-semibold text-dark mb-1"><?= htmlspecialchars(ucwords(strtolower($product['Product_Name'] ?? $product['Name']))) ?></h4>
            <span class="badge bg-light text-dark fw-medium px-2.5 py-1 mb-3">
                <?= htmlspecialchars($product['Category'] ?? 'Uncategorized') ?>
            </span>
            <p class="text-muted small mb-0 text-start px-2">
                <strong>Description:</strong><br>
                <?= htmlspecialchars($product['Description'] ?? 'No description provided.') ?>
            </p>
        </div>
    </div>

    <!-- Right Column: Detailed Metrics & Financial Breakdown -->
    <div class="col-lg-8">
        <div class="card border border-light-subtle shadow-sm rounded-3 bg-white p-4">
            <h5 class="fw-semibold text-dark fs-6 mb-3 pb-2 border-bottom">Product Metrics & Financials</h5>
            
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="p-3 bg-light rounded-3 border border-light-subtle">
                        <span class="text-muted small d-block mb-1">Unit Price</span>
                        <h4 class="fw-bold text-primary mb-0">₱<?= number_format($product['Product_Price'] ?? $product['Price'], 2) ?></h4>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 bg-light rounded-3 border border-light-subtle">
                        <span class="text-muted small d-block mb-1">Cost Price</span>
                        <h4 class="fw-bold text-dark mb-0">₱<?= number_format($product['Cost_Price'] ?? 0, 2) ?></h4>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 bg-light rounded-3 border border-light-subtle">
                        <span class="text-muted small d-block mb-1">Current Stock</span>
                        <h4 class="fw-bold text-success mb-0"><?= htmlspecialchars($product['Stock'] ?? $product['Product_Stock']) ?> units</h4>
                    </div>
                </div>
            </div>

            <h6 class="fw-semibold text-dark fs-7 mb-2 text-uppercase text-muted">Activity Statistics</h6>
            <ul class="list-group list-group-flush border rounded-3 mb-4">
                <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-3">
                    <span class="text-muted small">Total Quantity Sold</span>
                    <span class="fw-semibold text-dark"><?= htmlspecialchars($product['Total_Quantity_Sold'] ?? 0) ?> units</span>
                </li>
                <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-3">
                    <span class="text-muted small">Active Debt / Credit Counts</span>
                    <span class="fw-semibold text-warning"><?= htmlspecialchars($product['Total_Debt_Count'] ?? 0) ?> records</span>
                </li>
            </ul>

            <div class="d-flex justify-content-end gap-2">
                <a href="/inventory?id=<?= $product['Product_ID'] ?>&action=productModal" class="btn btn-sm btn-dark px-3 py-2 rounded-2 fw-medium">
                    <i class="bi bi-plus-lg me-1"></i> Add Stock
                </a>
            </div>
        </div>
    </div>
</div>