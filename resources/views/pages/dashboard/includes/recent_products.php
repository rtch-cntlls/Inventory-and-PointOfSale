<div class="card stat-card border-0 rounded-4 h-100 bg-white overflow-hidden">
    <div class="card-header bg-white border-bottom border-light-subtle py-3 px-4 d-flex justify-content-between align-items-center">
        <h6 class="fw-semibold text-dark mb-0" style="font-size: 0.875rem;">Recent Products</h6>
        <a href="/inventory" class="small text-decoration-none fw-medium text-primary">View all</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="bg-light text-uppercase text-muted" style="font-size: 0.675rem; letter-spacing: 0.04em;">
                    <tr>
                        <th class="py-2 px-3 fw-semibold border-bottom">Product / Category</th>
                        <th class="py-2 px-3 fw-semibold border-bottom text-end">Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentProducts)): ?>
                        <?php foreach ($recentProducts as $row): ?>
                            <tr>
                                <td class="px-3">
                                    <div class="fw-medium text-dark"><?php echo htmlspecialchars((string) ($row['Product_Name'] ?? '')); ?></div>
                                    <span class="badge bg-light text-secondary border mt-1" style="font-size: 0.6875rem;">
                                        <?php echo htmlspecialchars((string) ($row['Product_Category'] ?? '')); ?>
                                    </span>
                                </td>
                                <td class="px-3 text-dark fw-semibold text-end">₱<?php echo number_format((float) ($row['Product_Price'] ?? 0), 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="text-center py-4 text-muted small">No recent products found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
