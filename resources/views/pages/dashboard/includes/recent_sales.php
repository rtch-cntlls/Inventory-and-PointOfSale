<div class="card sales-card border rounded-3 h-100 d-flex flex-column bg-white overflow-hidden">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="sales-icon rounded-3 d-flex align-items-center justify-content-center">
                <i class="bi bi-bag-check-fill"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h5 class="sales-title fw-semibold text-dark mb-0">
                        Recent Sales
                    </h5>
                    <span class="badge sales-count rounded-pill fw-medium">
                        <?php echo count($recentSales ?? []); ?> latest
                    </span>
                </div>
                <p class="sales-subtitle text-muted mb-0">
                    Latest product transactions recorded across your store
                </p>
            </div>
        </div>

        <a href="/sales" class="btn btn-sm sales-link rounded-3 px-3 py-2 fw-medium d-inline-flex align-items-center gap-1">
            View all
            <i class="bi bi-arrow-up-right sales-link-icon"></i>
        </a>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table sales-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Product</th>
                        <th>Unit Price</th>
                        <th>Qty</th>
                        <th class="pe-4 text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentSales)): ?>
                        <?php foreach ($recentSales as $row): ?>
                            <?php
                            $productName = (string) ($row['Product_Sold'] ?? '');
                            $initial     = strtoupper(mb_substr(trim($productName), 0, 1)) ?: 'P';
                            $price       = (float) ($row['Selling_Price'] ?? 0);
                            $qty         = (int) ($row['Quantity_Sold'] ?? 0);
                            $total       = (float) ($row['Total_Amount'] ?? 0);
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="product-initial rounded-2 d-flex align-items-center justify-content-center fw-semibold">
                                            <?php echo htmlspecialchars($initial); ?>
                                        </div>
                                        <span class="product-name fw-medium text-dark">
                                            <?php echo htmlspecialchars($productName); ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="text-secondary money-value">
                                    ₱<?php echo number_format($price, 2); ?>
                                </td>
                                <td>
                                    <span class="badge qty-pill rounded-pill fw-medium money-value">
                                        ×<?php echo $qty; ?>
                                    </span>
                                </td>
                                <td class="pe-4 text-end">
                                    <span class="sale-total fw-semibold text-dark money-value">
                                        ₱<?php echo number_format($total, 2); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center py-5 px-4">
                                <div class="empty-sales-icon rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                    <i class="bi bi-bag-x text-secondary"></i>
                                </div>
                                <div class="empty-sales-title fw-medium text-dark mb-1">
                                    No sales recorded yet
                                </div>
                                <p class="empty-sales-text text-muted mb-0">
                                    Transactions will appear here as soon as orders are completed.
                                </p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
