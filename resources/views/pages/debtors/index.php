<?php
// Ensure a CSRF token is available for payment/settlement POST actions.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['csrf_token'];

$debts         = is_array($debts ?? null) ? $debts : [];
$debtItemsById = is_array($debtItemsById ?? null) ? $debtItemsById : [];
$summaryData   = is_array($summary ?? null) ? $summary : [];

$search       = (string) ($search ?? '');
$statusFilter = strtolower((string) ($statusFilter ?? 'all'));
$dateFilter   = trim((string) ($dateFilter ?? ''));
$currentPage  = max(1, (int) ($page ?? 1));
$totalPages   = max(1, (int) ($totalPages ?? 1));
$totalRows    = (int) ($totalRows ?? count($debts));
$perPage      = max(1, (int) ($perPage ?? 10));
$showingFrom  = $totalRows > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$showingTo    = $totalRows > 0 ? min($totalRows, $showingFrom + count($debts) - 1) : 0;

$windowStart = max(1, $currentPage - 2);
$windowEnd   = min($totalPages, $currentPage + 2);

$buildDebtorsUrl = static function (array $overrides = []) use ($search, $statusFilter, $dateFilter, $currentPage): string {
    $query = array_filter([
        'search' => $search !== '' ? $search : null,
        'status' => ($statusFilter !== '' && $statusFilter !== 'all') ? $statusFilter : null,
        'date'   => $dateFilter !== '' ? $dateFilter : null,
        'page'   => $currentPage > 1 ? $currentPage : null,
    ], static fn($v) => $v !== null);

    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($query[$k]);
        } else {
            $query[$k] = $v;
        }
    }

    $qs = http_build_query($query);
    return '/debtors' . ($qs !== '' ? '?' . $qs : '');
};
?>

<div>
    <!-- Page Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h1 class="sales-page-title fw-semibold text-dark mb-0">Debtors &amp; Credit</h1>
                <span class="badge widget-count rounded-pill fw-medium tabular-nums">
                    <?php echo number_format($totalRows); ?> records
                </span>
            </div>
            <p class="sales-page-subtitle text-muted mb-0 mt-1">
                Track customer credit balances, partial payments, and settled POS tickets
            </p>
        </div>

        <a href="/pos" class="btn btn-sm btn-dark rounded-3 px-3 py-2 fw-medium d-inline-flex align-items-center gap-1">
            <i class="bi bi-plus-lg"></i>
            <span>New Credit Sale</span>
        </a>
    </div>

    <!-- Flash Alerts -->
    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success border rounded-3 d-flex align-items-center justify-content-between gap-3 px-4 py-3 mb-3 inventory-alert-success" role="alert">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <i class="bi bi-check-circle-fill flex-shrink-0"></i>
                <span class="small fw-medium text-dark"><?php echo htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="Dismiss"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger border rounded-3 d-flex align-items-center justify-content-between gap-3 px-4 py-3 mb-3" role="alert">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                <span class="small fw-medium"><?php echo htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="Dismiss"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($dbError)): ?>
        <div class="alert alert-warning border rounded-3 d-flex align-items-center gap-2 px-4 py-3 mb-4 small" role="alert">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
            <span>
                Some credit records could not be loaded.
                <?php if (!empty($errorRef)): ?>
                    Reference: <strong class="tabular-nums"><?php echo htmlspecialchars((string) $errorRef, ENT_QUOTES, 'UTF-8'); ?></strong>.
                <?php endif; ?>
            </span>
        </div>
    <?php endif; ?>

    <!-- KPI Cards & Filter Bar -->
    <?php require __DIR__ . '/includes/kpi_cards.php'; ?>
    <?php require __DIR__ . '/includes/filters.php'; ?>

    <!-- Debtors Table Card -->
    <div class="card widget-card border rounded-3 bg-white overflow-hidden">
        <div class="table-responsive">
            <table class="table widget-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Customer &amp; Receipt</th>
                        <th>Status</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Balance Due</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($debts)): ?>
                        <?php foreach ($debts as $debt): ?>
                            <?php
                            $debtId       = (int) ($debt['id'] ?? 0);
                            $customer     = (string) ($debt['customer_name'] ?? 'Walk-in Customer');
                            $receipt      = trim((string) ($debt['receipt_no'] ?? ''));
                            $status       = strtolower((string) ($debt['status'] ?? 'pending'));
                            $totalAmount  = (float) ($debt['total_amount'] ?? 0);
                            $paidAmount   = (float) ($debt['paid_amount'] ?? 0);
                            $balanceDue   = (float) ($debt['balance_due'] ?? 0);
                            $itemCount    = (int) ($debt['item_count'] ?? 0);
                            $soldTs       = !empty($debt['sold_at']) ? strtotime((string) $debt['sold_at']) : false;
                            $itemsJson    = htmlspecialchars((string) json_encode($debtItemsById[$debtId] ?? []), ENT_QUOTES, 'UTF-8');

                            $badgeClass = match ($status) {
                                'paid'    => 'is-active',
                                'partial' => 'is-low',
                                default   => 'is-out',
                            };
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-medium text-dark"><?php echo htmlspecialchars($customer, ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="small text-muted tabular-nums">
                                        <?php echo htmlspecialchars($receipt !== '' ? '#' . $receipt : 'Debt #' . $debtId, ENT_QUOTES, 'UTF-8'); ?>
                                        &middot; <?php echo number_format($itemCount); ?> items
                                        <?php if ($soldTs !== false): ?>
                                            &middot; <?php echo date('M j, Y', $soldTs); ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge rounded-pill fw-semibold inventory-status <?php echo $badgeClass; ?>">
                                        <?php echo htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td class="text-end tabular-nums fw-medium text-dark">₱<?php echo number_format($totalAmount, 2); ?></td>
                                <td class="text-end tabular-nums text-success">₱<?php echo number_format($paidAmount, 2); ?></td>
                                <td class="text-end tabular-nums fw-semibold <?php echo $balanceDue > 0 ? 'text-danger' : 'text-dark'; ?>">
                                    ₱<?php echo number_format($balanceDue, 2); ?>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <button type="button"
                                                class="btn btn-sm filter-trigger rounded-3 px-2 py-1 js-view-debt-items"
                                                data-customer="<?php echo htmlspecialchars($customer, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-receipt="<?php echo htmlspecialchars($receipt, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-items="<?php echo $itemsJson; ?>">
                                            Items
                                        </button>

                                        <?php if ($balanceDue > 0 && $canRecordPayment): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-dark rounded-3 px-3 py-1 js-pay-debt"
                                                    data-debt-id="<?php echo $debtId; ?>"
                                                    data-customer="<?php echo htmlspecialchars($customer, ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-balance="<?php echo htmlspecialchars(number_format($balanceDue, 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-csrf="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                                Pay
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($balanceDue > 0 && $canSettleDebt): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-success rounded-3 px-2 py-1 js-settle-debt"
                                                    data-debt-id="<?php echo $debtId; ?>"
                                                    data-customer="<?php echo htmlspecialchars($customer, ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-balance="<?php echo htmlspecialchars(number_format($balanceDue, 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-csrf="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                                Settle
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 px-4">
                                <div class="fw-medium text-dark mb-1">No credit accounts found</div>
                                <p class="small text-muted mb-0">Credit sales made in the POS terminal appear here automatically.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        <div class="border-top px-4 py-3 bg-white d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="small text-muted tabular-nums">
                Showing <span class="fw-semibold text-dark"><?php echo number_format($showingFrom); ?></span>&ndash;<span class="fw-semibold text-dark"><?php echo number_format($showingTo); ?></span>
                of <span class="fw-semibold text-dark"><?php echo number_format($totalRows); ?></span>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav aria-label="Debtors pagination">
                    <ul class="pagination pagination-sm mb-0 gap-1 category-pagination">
                        <li class="page-item <?php echo $currentPage <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link rounded-3" href="<?php echo htmlspecialchars($buildDebtorsUrl(['page' => max(1, $currentPage - 1)]), ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($p = $windowStart; $p <= $windowEnd; $p++): ?>
                            <li class="page-item <?php echo $p === $currentPage ? 'active' : ''; ?>">
                                <a class="page-link rounded-3 tabular-nums" href="<?php echo htmlspecialchars($buildDebtorsUrl(['page' => $p]), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $p; ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $currentPage >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link rounded-3" href="<?php echo htmlspecialchars($buildDebtorsUrl(['page' => min($totalPages, $currentPage + 1)]), ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/items_modal.php'; ?>
<?php require __DIR__ . '/includes/payment_modal.php'; ?>
