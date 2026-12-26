<div class="card stat-card border-0 rounded-4 h-100 bg-white overflow-hidden">
    <div class="card-header bg-white border-bottom border-light-subtle py-3 px-4 d-flex justify-content-between align-items-center">
        <h6 class="fw-semibold text-dark mb-0" style="font-size: 0.875rem;">Recent Debtors</h6>
        <a href="/debt" class="small text-decoration-none fw-medium text-primary">View all</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="bg-light text-uppercase text-muted" style="font-size: 0.675rem; letter-spacing: 0.04em;">
                    <tr>
                        <th class="py-2 px-3 fw-semibold border-bottom">Customer Name</th>
                        <th class="py-2 px-3 fw-semibold border-bottom text-end">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentDebtors)): ?>
                        <?php foreach ($recentDebtors as $row): ?>
                            <tr>
                                <td class="px-3 fw-medium text-dark"><?php echo htmlspecialchars((string) ($row['Customer_Name'] ?? '')); ?></td>
                                <td class="px-3 text-muted text-end" style="font-size: 0.775rem;">
                                    <?php
                                    $ts = !empty($row['Date']) ? strtotime((string) $row['Date']) : false;
                                    echo htmlspecialchars($ts ? date('m-d-Y', $ts) : '—');
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="text-center py-4 text-muted small">No recent debtors found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
