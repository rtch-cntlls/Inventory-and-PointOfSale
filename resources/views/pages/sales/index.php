<?php
// Normalize view data and resolve asset/public prefixes for standalone or layout rendering.
$rows        = is_array($salesRows ?? null) ? $salesRows : [];
$summaryData = is_array($summary ?? null) ? $summary : [];

$docRoot     = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/\\') : '';
$projectRoot = realpath(__DIR__ . '/../../../..');
$cacheBust   = time();

$publicPrefix = '/public/';
if ($docRoot !== '' && is_dir($docRoot . '/images/products/uploads')) {
    $publicPrefix = '/';
} elseif ($docRoot !== '' && is_dir($docRoot . '/public/images/products/uploads')) {
    $publicPrefix = '/public/';
} elseif ($projectRoot !== false && is_dir($projectRoot . '/public/images/products/uploads')) {
    $publicPrefix = '/public/';
}
$uploadsBase = $publicPrefix . 'images/products/uploads/';
$stylePrefix = ($docRoot !== '' && is_dir($docRoot . '/style')) ? '/style' : '/public/style';

$logoFallback = $publicPrefix . 'img/logo.png';
if ($projectRoot !== false) {
    foreach (['logo.png', 'logo.jpg', 'logo.jpeg', 'logo.webp', 'logo.svg'] as $logoFile) {
        if (is_file($projectRoot . '/public/img/' . $logoFile)) {
            $logoFallback = $publicPrefix . 'img/' . $logoFile;
            break;
        }
    }
}

// Safely resolve product thumbnails inside the uploads directory with a logo fallback.
$resolveSalesImg = static function (array $row) use ($uploadsBase, $logoFallback, $projectRoot): string {
    $raw = trim((string) ($row['product_img'] ?? ''));
    if ($raw === '') {
        return $logoFallback;
    }
    if (preg_match('#^https?://#i', $raw)) {
        return $raw;
    }
    $clean = ltrim((string) preg_replace('#^(public/)?images/products/uploads/#i', '', $raw), '/');
    if ($clean === '') {
        return $logoFallback;
    }
    if ($projectRoot !== false) {
        $uploadRoot = realpath($projectRoot . '/public/images/products/uploads');
        $disk       = $uploadRoot !== false ? realpath($uploadRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $clean)) : false;
        if ($disk === false || strpos($disk, $uploadRoot . DIRECTORY_SEPARATOR) !== 0 || !is_file($disk)) {
            return $logoFallback;
        }
    }
    return $uploadsBase . implode('/', array_map('rawurlencode', explode('/', $clean)));
};

// Normalize filter defaults so pagination and links preserve active query parameters.
$search        = (string) ($search ?? '');
$paymentFilter = (string) ($paymentFilter ?? '');
$statusFilter  = (string) ($statusFilter ?? '');
$rangeDays     = (int) ($rangeDays ?? 30);

$buildSalesUrl = static function (array $overrides = []) use ($search, $paymentFilter, $statusFilter, $rangeDays, $page): string {
    $query = array_filter([
        'search'  => $search !== '' ? $search : null,
        'payment' => ($paymentFilter !== '' && $paymentFilter !== 'all') ? $paymentFilter : null,
        'status'  => ($statusFilter !== '' && $statusFilter !== 'all') ? $statusFilter : null,
        'range'   => $rangeDays !== 30 ? $rangeDays : null,
        'page'    => ($page ?? 1) > 1 ? (int) $page : null,
    ], static fn($v) => $v !== null);

    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($query[$k]);
        } else {
            $query[$k] = $v;
        }
    }

    $qs = http_build_query($query);
    return '/sales' . ($qs !== '' ? '?' . $qs : '');
};

$buildPageUrl = static function (int $targetPage) use ($buildSalesUrl): string {
    return $buildSalesUrl(['page' => $targetPage > 1 ? $targetPage : null]);
};

// Normalize pagination bounds and counts.
$currentPage = max(1, (int) ($page ?? 1));
$totalPages  = max(1, (int) ($totalPages ?? 1));
$totalItems  = (int) ($totalRows ?? count($rows));
$perPage     = max(1, (int) ($perPage ?? 10));
$showingFrom = $totalItems > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$showingTo   = $totalItems > 0 ? min($totalItems, $showingFrom + count($rows) - 1) : 0;

$windowStart = max(1, $currentPage - 2);
$windowEnd   = min($totalPages, $currentPage + 2);

$paymentLabels = [
    'cash'     => 'Cash',
    'credit'   => 'Credit',
    'gcash'    => 'GCash',
    'card'     => 'Card',
    'transfer' => 'Transfer',
    'mixed'    => 'Split',
];

$errorRef = trim((string) ($errorRef ?? ''));
?>

<link rel="stylesheet" href="<?php echo htmlspecialchars($stylePrefix, ENT_QUOTES, 'UTF-8'); ?>/admin/sales/index.css?v=<?php echo $cacheBust; ?>">

<div>
    <!-- Page Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h1 class="sales-page-title fw-semibold text-dark mb-0">Sales History</h1>
                <span class="badge sales-count-pill rounded-pill fw-medium tabular-nums">
                    <?php echo number_format($totalItems); ?> line items
                </span>
            </div>
            <p class="sales-page-subtitle text-muted mb-0 mt-1">
                Itemized transactions, payment channels, and realized gross margin
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="/pos" class="btn btn-sm btn-primary rounded-3 px-3 py-2 fw-medium d-inline-flex align-items-center gap-1">
                <i class="bi bi-plus-lg"></i>
                <span>New POS Sale</span>
            </a>
        </div>
    </div>

    <!-- Query Failure Banner -->
    <?php if (!empty($dbError)): ?>
        <div class="alert alert-warning border rounded-3 d-flex align-items-center gap-2 px-4 py-3 mb-4 small" role="alert">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
            <span>
                Some sales figures could not be loaded from the database.
                <?php if ($errorRef !== ''): ?>
                    Reference: <strong class="tabular-nums"><?php echo htmlspecialchars($errorRef, ENT_QUOTES, 'UTF-8'); ?></strong>.
                <?php endif; ?>
            </span>
        </div>
    <?php endif; ?>

    <!-- KPI Summary Cards -->
    <?php require __DIR__ . '/includes/kpi_cards.php'; ?>

    <!-- Filter Controls -->
    <?php require __DIR__ . '/includes/filters.php'; ?>

    <!-- Ledger Card -->
    <div class="card sales-ledger-card border rounded-3 bg-white overflow-hidden">
        <div class="table-responsive">
            <table class="table sales-ledger-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Product &amp; Receipt</th>
                        <th>Customer</th>
                        <th>Channel</th>
                        <th>Status</th>
                        <th class="text-end">Qty</th>
                        <th class="pe-4 text-end">Total &amp; GP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $name      = ucwords(strtolower((string) ($row['product_name'] ?? 'Unnamed Product')));
                            $imgSrc    = $resolveSalesImg($row);
                            $receipt   = trim((string) ($row['receipt_no'] ?? ''));
                            $sku       = trim((string) ($row['sku'] ?? ''));
                            $customer  = trim((string) ($row['customer_name'] ?? ''));
                            $method    = strtolower((string) ($row['payment_method'] ?? 'cash'));
                            $channel   = $paymentLabels[$method] ?? ucfirst($method);
                            $status    = strtolower((string) ($row['payment_status'] ?? 'completed'));
                            $unit      = trim((string) ($row['unit'] ?? 'pc')) ?: 'pc';
                            $qty       = (int) ($row['qty_sold'] ?? 0);
                            $price     = (float) ($row['unit_price'] ?? 0);
                            $total     = (float) ($row['line_total'] ?? ($qty * $price));
                            $profit    = (float) ($row['line_profit'] ?? 0);
                            $soldTs    = !empty($row['sold_at']) ? strtotime((string) $row['sold_at']) : false;
                            $metaParts = array_filter([
                                $receipt !== '' ? '#' . $receipt : null,
                                $soldTs !== false ? date('M j, Y g:i A', $soldTs) : null,
                                $sku !== '' ? $sku : null,
                            ]);
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?php echo htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8'); ?>"
                                             alt="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"
                                             class="sales-thumb rounded-2 border object-fit-cover flex-shrink-0"
                                             loading="lazy"
                                             onerror="this.onerror=null; this.src='<?php echo htmlspecialchars($logoFallback, ENT_QUOTES, 'UTF-8'); ?>';">
                                        <div class="min-w-0">
                                            <div class="fw-medium text-dark text-truncate">
                                                <?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                            <div class="small text-muted tabular-nums text-truncate">
                                                <?php echo htmlspecialchars(implode(' · ', $metaParts), ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td class="text-nowrap">
                                    <?php if ($customer !== ''): ?>
                                        <span class="small fw-medium text-dark"><?php echo htmlspecialchars($customer, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php else: ?>
                                        <span class="small text-muted">Walk-in</span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-nowrap">
                                    <span class="badge sales-channel-pill rounded-pill fw-medium">
                                        <?php echo htmlspecialchars($channel, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>

                                <td class="text-nowrap">
                                    <?php
                                    $statusClass = in_array($status, ['voided', 'refunded'], true)
                                        ? 'is-void'
                                        : 'is-paid';
                                    ?>
                                    <span class="badge sales-status-pill rounded-pill fw-medium <?php echo $statusClass; ?>">
                                        <?php echo htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>

                                <td class="text-end text-nowrap tabular-nums">
                                    <div class="fw-medium text-dark">
                                        &times;<?php echo number_format($qty); ?>
                                        <span class="text-muted small"><?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                    <div class="small text-muted">₱<?php echo number_format($price, 2); ?></div>
                                </td>

                                <td class="pe-4 text-end text-nowrap tabular-nums">
                                    <div class="fw-semibold text-dark">₱<?php echo number_format($total, 2); ?></div>
                                    <div class="small <?php echo $profit >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo ($profit >= 0 ? '+' : '') . '₱' . number_format($profit, 2); ?> GP
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 px-4">
                                <div class="sales-empty-icon rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
                                    <i class="bi bi-receipt-cutoff text-secondary"></i>
                                </div>
                                <div class="fw-medium text-dark mb-1">No sales records found</div>
                                <p class="small text-muted mb-0">
                                    Try clearing a filter or complete a transaction in the POS terminal.
                                </p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="border-top px-4 py-3 bg-white d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="small text-muted tabular-nums">
                Showing <span class="fw-semibold text-dark"><?php echo number_format($showingFrom); ?></span>&ndash;<span class="fw-semibold text-dark"><?php echo number_format($showingTo); ?></span>
                of <span class="fw-semibold text-dark"><?php echo number_format($totalItems); ?></span>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav aria-label="Sales history pagination">
                    <ul class="pagination pagination-sm mb-0 gap-1 category-pagination">
                        <li class="page-item <?php echo $currentPage <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link rounded-3"
                               href="<?php echo htmlspecialchars($buildPageUrl(max(1, $currentPage - 1)), ENT_QUOTES, 'UTF-8'); ?>"
                               aria-label="Previous page">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php if ($windowStart > 1): ?>
                            <li class="page-item">
                                <a class="page-link rounded-3 tabular-nums"
                                   href="<?php echo htmlspecialchars($buildPageUrl(1), ENT_QUOTES, 'UTF-8'); ?>">1</a>
                            </li>
                            <?php if ($windowStart > 2): ?>
                                <li class="page-item disabled"><span class="page-link border-0 bg-transparent">&hellip;</span></li>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($p = $windowStart; $p <= $windowEnd; $p++): ?>
                            <li class="page-item <?php echo $p === $currentPage ? 'active' : ''; ?>">
                                <a class="page-link rounded-3 tabular-nums"
                                   href="<?php echo htmlspecialchars($buildPageUrl($p), ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo $p; ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($windowEnd < $totalPages): ?>
                            <?php if ($windowEnd < $totalPages - 1): ?>
                                <li class="page-item disabled"><span class="page-link border-0 bg-transparent">&hellip;</span></li>
                            <?php endif; ?>
                            <li class="page-item">
                                <a class="page-link rounded-3 tabular-nums"
                                   href="<?php echo htmlspecialchars($buildPageUrl($totalPages), ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo $totalPages; ?>
                                </a>
                            </li>
                        <?php endif; ?>

                        <li class="page-item <?php echo $currentPage >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link rounded-3"
                               href="<?php echo htmlspecialchars($buildPageUrl(min($totalPages, $currentPage + 1)), ENT_QUOTES, 'UTF-8'); ?>"
                               aria-label="Next page">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>
