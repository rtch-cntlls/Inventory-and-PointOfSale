<div class="card widget-card border rounded-3 h-100 bg-white overflow-hidden">
    <div class="card-header widget-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="widget-icon rounded-3 d-flex align-items-center justify-content-center">
                <i class="bi bi-people-fill"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h6 class="widget-title fw-semibold text-dark mb-0">
                        Recent Debtors
                    </h6>
                    <span class="badge widget-count rounded-pill fw-medium">
                        <?php echo count($recentDebtors ?? []); ?> latest
                    </span>
                </div>
                <p class="widget-subtitle text-muted mb-0">
                    Latest credit accounts recorded
                </p>
            </div>
        </div>

        <a href="/debt" class="btn btn-sm widget-action rounded-3 px-3 py-2 fw-medium d-inline-flex align-items-center gap-1">
            View all
            <i class="bi bi-arrow-up-right widget-action-icon"></i>
        </a>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table widget-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Customer Name</th>
                        <th class="pe-4 text-end">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentDebtors)): ?>
                        <?php foreach ($recentDebtors as $row): ?>
                            <?php
                            $customerName = (string) ($row['Customer_Name'] ?? '');
                            $initial      = strtoupper(mb_substr(trim($customerName), 0, 1)) ?: 'C';
                            $ts           = !empty($row['Date']) ? strtotime((string) $row['Date']) : false;
                            $formatted    = $ts ? date('M d, Y', $ts) : '—';
                            $amount       = isset($row['Total_Amount']) ? (float) $row['Total_Amount'] : null;
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="widget-avatar widget-avatar-amber rounded-2 d-flex align-items-center justify-content-center fw-semibold">
                                            <?php echo htmlspecialchars($initial); ?>
                                        </div>
                                        <div>
                                            <div class="widget-primary-text fw-medium text-dark">
                                                <?php echo htmlspecialchars($customerName); ?>
                                            </div>
                                            <?php if ($amount !== null): ?>
                                                <span class="badge widget-pill rounded-pill fw-medium mt-1 money-value">
                                                    ₱<?php echo number_format($amount, 2); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="pe-4 text-end">
                                    <span class="widget-meta-text text-muted money-value">
                                        <?php echo htmlspecialchars($formatted); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="text-center py-5 px-4">
                                <div class="widget-empty-icon rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                    <i class="bi bi-person-x text-secondary"></i>
                                </div>
                                <div class="widget-primary-text fw-medium text-dark mb-1">
                                    No debtors found
                                </div>
                                <p class="widget-meta-text text-muted mb-0">
                                    Customer credit entries will appear here.
                                </p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
