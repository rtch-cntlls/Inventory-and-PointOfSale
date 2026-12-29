<?php
// Normalize core product identifiers and catalog attributes across legacy and current column aliases.
$productId    = (int) ($product['id'] ?? $product['Product_ID'] ?? 0);
$rawName      = (string) ($product['product_name'] ?? $product['Name'] ?? 'Unnamed Product');
$productName  = ucwords(strtolower($rawName));
$category     = (string) ($product['category_name'] ?? $product['Category'] ?? 'Uncategorized');
$skuCode      = trim((string) ($product['sku'] ?? ''));
if ($skuCode === '') {
    $skuCode = 'PD-' . str_pad((string) $productId, 4, '0', STR_PAD_LEFT);
}
$barcode      = trim((string) ($product['barcode'] ?? ''));
$brand        = trim((string) ($product['brand'] ?? ''));
$unit         = trim((string) ($product['unit'] ?? 'pc')) ?: 'pc';
$packSize     = trim((string) ($product['pack_size'] ?? ''));
$taxRate      = (float) ($product['tax_rate'] ?? 0);
$reorderLevel = (int) ($product['reorder_level'] ?? 10);
$isActive     = (int) ($product['is_active'] ?? 1) === 1;
$description  = trim((string) ($product['description'] ?? $product['Description'] ?? ''));

// Normalize pricing, stock, sales, and credit counters.
$unitPrice    = (float) ($product['product_price'] ?? $product['unit_price'] ?? $product['Price'] ?? 0);
$costPrice    = (float) ($product['cost_price'] ?? $product['Cost_Price'] ?? 0);
$stockQty     = (int) ($product['product_stock'] ?? $product['stock_qty'] ?? $product['Stock'] ?? 0);
$soldQty      = (int) ($product['total_quantity_sold'] ?? $product['Total_Quantity_Sold'] ?? 0);
$debtCount    = (int) ($product['total_debt_entries'] ?? $product['Total_Debt_Count'] ?? 0);

// Calculate unit margin, markup, inventory valuation, and projected gross profit.
$unitProfit   = $unitPrice - $costPrice;
$marginPct    = $unitPrice > 0 ? (($unitProfit / $unitPrice) * 100) : 0.0;
$markupPct    = $costPrice > 0 ? (($unitProfit / $costPrice) * 100) : 0.0;
$stockCostVal = $costPrice * max(0, $stockQty);
$stockSellVal = $unitPrice * max(0, $stockQty);
$projectedGp  = $stockSellVal - $stockCostVal;

// Prefer realized revenue/profit aggregates when provided; fall back to estimated revenue.
$hasActualRevenue    = array_key_exists('total_revenue', $product ?? []) || array_key_exists('Total_Revenue', $product ?? []);
$estSalesRev         = $hasActualRevenue
    ? (float) ($product['total_revenue'] ?? $product['Total_Revenue'] ?? 0)
    : ($unitPrice * max(0, $soldQty));
$totalProfitRealized = (float) ($product['total_profit'] ?? $product['Total_Profit'] ?? 0);

// Compute stock availability badge styling and icon metadata.
$isOut        = ($stockQty <= 0);
$isLow        = (!$isOut && $stockQty <= $reorderLevel);
$statusClass  = !$isActive ? 'is-out' : ($isOut ? 'is-out' : ($isLow ? 'is-low' : 'is-active'));
$statusLabel  = !$isActive ? 'Inactive' : ($isOut ? 'Out of Stock' : ($isLow ? 'Low Stock' : 'In Stock'));
$statusIcon   = !$isActive
    ? 'bi-slash-circle-fill'
    : ($isOut ? 'bi-exclamation-circle-fill' : ($isLow ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill'));

// Resolve public asset paths for both document-root and /public-prefixed deployments.
$projectRoot  = realpath(__DIR__ . '/../../../../');
$docRoot      = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/\\') : '';
$hasPublicDir = ($docRoot !== '' && is_dir($docRoot . '/public/img'));

// Locate the fallback logo asset across common image extensions.
$placeholderRel = 'img/logo';
if ($projectRoot !== false) {
    $basePlaceholder = $projectRoot . '/public/img/logo';
    if (!is_file($basePlaceholder)) {
        foreach (['.png', '.jpg', '.jpeg', '.webp', '.svg'] as $ext) {
            if (is_file($basePlaceholder . $ext)) {
                $placeholderRel = 'img/logo' . $ext;
                break;
            }
        }
    }
}
$placeholderSrc = ($hasPublicDir ? '/public/' : '/') . $placeholderRel;

// Validate that the uploaded product image stays inside the uploads directory before rendering.
$rawImg       = trim((string) ($product['product_img'] ?? $product['Product_Img'] ?? ''));
$cleanImg     = ltrim((string) preg_replace('#^(public/)?images/products/uploads/#i', '', $rawImg), '/');
$uploadDisk   = realpath(__DIR__ . '/../../../../public/images/products/uploads');
$targetDisk   = ($uploadDisk && $cleanImg !== '') ? realpath($uploadDisk . DIRECTORY_SEPARATOR . $cleanImg) : false;

$hasImage = (
    $targetDisk !== false
    && strpos($targetDisk, $uploadDisk . DIRECTORY_SEPARATOR) === 0
    && is_file($targetDisk)
);

// Encode each path segment so filenames with spaces or special characters remain safe URLs.
$uploadsBase = ($docRoot !== '' && is_dir($docRoot . '/public/images/products/uploads'))
    ? '/public/images/products/uploads/'
    : '/images/products/uploads/';
$encodedPath = implode('/', array_map('rawurlencode', explode('/', $cleanImg)));
$imageSrc    = $hasImage ? $uploadsBase . $encodedPath : $placeholderSrc;

// Build header metadata line parts.
$metaHeaderParts = array_filter([
    'SKU: ' . $skuCode,
    $barcode !== '' ? 'Barcode: ' . $barcode : null,
    $brand !== '' ? $brand : null,
    $category,
]);

// Filter movement log to opening stock and restock entries only.
$rawMovements = is_array($movements ?? null) ? $movements : [];
$allowedTypes = ['purchase', 'opening', 'opening_stock'];

$filteredMovements = array_values(array_filter(
    $rawMovements,
    static function ($move) use ($allowedTypes): bool {
        if (!is_array($move)) {
            return false;
        }
        $typeKey = strtolower(trim((string) ($move['movement_type'] ?? '')));
        $refType = strtolower(trim((string) ($move['reference_type'] ?? '')));
        $notes   = strtolower(trim((string) ($move['notes'] ?? '')));

        if (in_array($typeKey, $allowedTypes, true)) {
            return true;
        }
        if ($typeKey === 'adjustment' && (
            str_contains($refType, 'opening')
            || str_contains($notes, 'opening stock')
            || str_contains($notes, 'initial stock')
            || str_contains($notes, 'restock')
        )) {
            return true;
        }
        return false;
    }
));

$totalIn       = 0;
$movementCount = count($filteredMovements);
$lastMovedRaw  = '';

foreach ($filteredMovements as $move) {
    $delta = (int) ($move['qty_delta'] ?? 0);
    if ($delta > 0) {
        $totalIn += $delta;
    }
    $created = (string) ($move['created_at'] ?? '');
    if ($created !== '' && ($lastMovedRaw === '' || strtotime($created) > strtotime($lastMovedRaw))) {
        $lastMovedRaw = $created;
    }
}

$lastMovedTs    = $lastMovedRaw !== '' ? strtotime($lastMovedRaw) : false;
$lastMovedLabel = $lastMovedTs !== false ? date('M j, Y · g:i A', $lastMovedTs) : 'No restocks or opening stock';

// Client-side / query-aware pagination (5 entries per page).
$logPerPage    = 5;
$logTotalPages = max(1, (int) ceil($movementCount / $logPerPage));
$logPage       = max(1, min($logTotalPages, (int) ($_GET['log_page'] ?? 1)));
$logOffset     = ($logPage - 1) * $logPerPage;
$pagedMovements = array_slice($filteredMovements, $logOffset, $logPerPage);

$buildLogPageUrl = static function (int $targetPage): string {
    $query = $_GET;
    $query['log_page'] = $targetPage;
    return '?' . http_build_query($query) . '#movement-log';
};

$movementLabels = [
    'purchase'      => 'Restock',
    'opening'       => 'Opening Stock',
    'opening_stock' => 'Opening Stock',
    'adjustment'    => 'Opening Stock',
];
?>

<div class="product-detail-page">
    <!-- Top Bar: Product title, status badge, metadata, and back navigation -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-2">
        <div class="d-flex align-items-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h4 class="fw-bold text-dark mb-0 product-title"><?php echo htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'); ?></h4>
                    <span class="badge rounded-pill fw-semibold d-inline-flex align-items-center gap-1 px-2 py-1 inventory-status <?php echo $statusClass; ?>">
                        <i class="bi <?php echo $statusIcon; ?>"></i>
                        <?php echo $statusLabel; ?>
                    </span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 text-muted small mt-1">
                    <?php foreach ($metaHeaderParts as $i => $part): ?>
                        <?php if ($i > 0): ?><span>&middot;</span><?php endif; ?>
                        <span class="tabular-nums"><?php echo htmlspecialchars($part, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <a href="/inventory" class="btn filter-trigger border-0 rounded-3 d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i>
            <span>Inventory</span>
        </a>
    </div>

    <!-- KPI Strip: Price, margin, stock, and sales highlights -->
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4">
        <div class="col">
            <div class="card widget-card border-0 rounded-4 bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="text-uppercase text-secondary fw-medium detail-kicker">Selling Price</span>
                        <div class="widget-icon widget-icon-indigo rounded-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-tag-fill"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold text-dark mb-1 tabular-nums">₱<?php echo number_format($unitPrice, 2); ?></h4>
                    <span class="text-muted small tabular-nums">
                        Cost: ₱<?php echo number_format($costPrice, 2); ?> &middot; <?php echo number_format($taxRate, 2); ?>% tax
                    </span>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card widget-card border-0 rounded-4 bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="text-uppercase text-secondary fw-medium detail-kicker">Unit Margin</span>
                        <div class="widget-icon widget-icon-emerald rounded-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-pie-chart-fill"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-1 tabular-nums <?php echo $unitProfit >= 0 ? 'text-success' : 'text-danger'; ?>">
                        <?php echo ($unitProfit >= 0 ? '+' : '') . '₱' . number_format($unitProfit, 2); ?>
                    </h4>
                    <span class="text-muted small tabular-nums">
                        <?php echo number_format($marginPct, 1); ?>% margin &middot; <?php echo number_format($markupPct, 1); ?>% markup
                    </span>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card widget-card border-0 rounded-4 bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="text-uppercase text-secondary fw-medium detail-kicker">On-Hand Stock</span>
                        <div class="widget-icon widget-icon-amber rounded-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-box-seam-fill"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold text-dark mb-1 tabular-nums"><?php echo number_format($stockQty); ?> <?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?></h4>
                    <span class="text-muted small tabular-nums">
                        Retail value: ₱<?php echo number_format($stockSellVal, 2); ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card widget-card border-0 rounded-4 bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="text-uppercase text-secondary fw-medium detail-kicker">Units Sold</span>
                        <div class="widget-icon widget-icon-sky rounded-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-bag-check-fill"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold text-dark mb-1 tabular-nums"><?php echo number_format($soldQty); ?></h4>
                    <span class="text-muted small tabular-nums">
                        Revenue: ₱<?php echo number_format($estSalesRev, 2); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Workspace -->
    <div class="row g-4 align-items-start">
        <!-- Left Column: Product Media, Description & Catalog Metadata -->
        <div class="col-lg-4">
            <div class="card widget-card border-0 rounded-4 bg-white overflow-hidden mb-4">
                <div class="detail-media-frame d-flex align-items-center justify-content-center p-4 border-bottom">
                    <img
                        src="<?php echo htmlspecialchars($imageSrc, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="<?php echo htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'); ?>"
                        class="detail-media-img rounded-3"
                    >
                </div>
                <div class="card-body p-4">
                    <h6 class="fw-semibold text-dark mb-2">Description</h6>
                    <p class="text-muted small mb-0 detail-description">
                        <?php echo $description !== ''
                            ? nl2br(htmlspecialchars($description, ENT_QUOTES, 'UTF-8'))
                            : 'No description has been added for this product yet.'; ?>
                    </p>
                </div>
            </div>

            <div class="card widget-card border-0 rounded-4 bg-white overflow-hidden">
                <div class="card-header widget-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-semibold text-dark mb-0">Catalog Metadata</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table widget-table align-middle mb-0">
                        <tbody>
                            <tr>
                                <td class="ps-4 text-muted">SKU Code</td>
                                <td class="pe-4 text-end fw-medium text-dark tabular-nums"><?php echo htmlspecialchars($skuCode, ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Barcode</td>
                                <td class="pe-4 text-end fw-medium text-dark tabular-nums"><?php echo htmlspecialchars($barcode !== '' ? $barcode : '—', ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Brand</td>
                                <td class="pe-4 text-end fw-medium text-dark"><?php echo htmlspecialchars($brand !== '' ? $brand : '—', ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Category</td>
                                <td class="pe-4 text-end">
                                    <span class="badge widget-pill rounded-pill fw-medium">
                                        <?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Unit / Pack Size</td>
                                <td class="pe-4 text-end fw-medium text-dark tabular-nums">
                                    <?php echo htmlspecialchars($unit . ($packSize !== '' ? ' · ' . $packSize : ''), ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Tax Rate</td>
                                <td class="pe-4 text-end fw-medium text-dark tabular-nums"><?php echo number_format($taxRate, 2); ?>%</td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Reorder Threshold</td>
                                <td class="pe-4 text-end fw-medium text-dark tabular-nums"><?php echo number_format($reorderLevel); ?> <?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Column: Financial Breakdown, Activity & Movement Log -->
        <div class="col-lg-8">
            <!-- Valuation & Projected Gross Profit -->
            <div class="card widget-card border-0 rounded-4 bg-white overflow-hidden mb-4">
                <div class="card-header widget-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-semibold text-dark mb-0">Financial &amp; Valuation Breakdown</h6>
                        <p class="widget-subtitle text-muted mb-0">Current inventory valuation based on cost and selling price</p>
                    </div>
                </div>
                <div class="card-body p-0">
                    <table class="table widget-table align-middle mb-0">
                        <tbody>
                            <tr>
                                <td class="ps-4 text-muted">Unit Cost Basis</td>
                                <td class="pe-4 text-end fw-semibold text-dark tabular-nums">₱<?php echo number_format($costPrice, 2); ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Unit Selling Price</td>
                                <td class="pe-4 text-end fw-semibold text-dark tabular-nums">₱<?php echo number_format($unitPrice, 2); ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Inventory Cost Value (Stock &times; Cost)</td>
                                <td class="pe-4 text-end fw-semibold text-dark tabular-nums">₱<?php echo number_format($stockCostVal, 2); ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 text-muted">Inventory Retail Value (Stock &times; Price)</td>
                                <td class="pe-4 text-end fw-semibold text-dark tabular-nums">₱<?php echo number_format($stockSellVal, 2); ?></td>
                            </tr>
                            <tr>
                                <td class="ps-4 fw-medium text-dark">Projected Gross Profit on Hand</td>
                                <td class="pe-4 text-end fw-bold tabular-nums <?php echo $projectedGp >= 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo ($projectedGp >= 0 ? '+' : '') . '₱' . number_format($projectedGp, 2); ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Realized Sales & Credit Ledger Totals -->
            <div class="card widget-card border-0 rounded-4 bg-white overflow-hidden mb-4">
                <div class="card-header widget-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-semibold text-dark mb-0">Activity &amp; Credit Exposure</h6>
                        <p class="widget-subtitle text-muted mb-0">Sales throughput and credit records tied to this item</p>
                    </div>
                </div>
                <div class="card-body p-0">
                    <table class="table widget-table align-middle mb-0">
                        <tbody>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-medium text-dark">Total Quantity Sold</div>
                                    <div class="small text-muted">Cumulative units fulfilled from orders</div>
                                </td>
                                <td class="pe-4 text-end fw-semibold text-dark tabular-nums">
                                    <?php echo number_format($soldQty); ?> <?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-medium text-dark">Realized Sales Revenue</div>
                                    <div class="small text-muted">Sum of recorded line totals from sale items</div>
                                </td>
                                <td class="pe-4 text-end fw-semibold text-dark tabular-nums">
                                    ₱<?php echo number_format($estSalesRev, 2); ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-medium text-dark">Realized Gross Profit</div>
                                    <div class="small text-muted">Sum of line profit snapshots from sale items</div>
                                </td>
                                <td class="pe-4 text-end fw-semibold tabular-nums <?php echo $totalProfitRealized >= 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo ($totalProfitRealized >= 0 ? '+' : '') . '₱' . number_format($totalProfitRealized, 2); ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-medium text-dark">Credit Ledger Entries</div>
                                    <div class="small text-muted">Customer credit tickets referencing this product</div>
                                </td>
                                <td class="pe-4 text-end">
                                    <span class="badge widget-pill rounded-pill fw-semibold tabular-nums <?php echo $debtCount > 0 ? 'text-warning-emphasis' : ''; ?>">
                                        <?php echo number_format($debtCount); ?> records
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Inventory Movement Log (Restock & Opening Stock only, 5 per page) -->
            <div id="movement-log" class="card widget-card border-0 rounded-4 bg-white overflow-hidden">
                <div class="card-header widget-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h6 class="fw-semibold text-dark mb-0">Inventory Movement Log</h6>
                        <p class="widget-subtitle text-muted mb-0">
                            Opening stock &amp; restocks only &middot; Last move: <?php echo htmlspecialchars($lastMovedLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 small tabular-nums">
                        <span class="badge widget-pill rounded-pill fw-medium text-success">
                            +<?php echo number_format($totalIn); ?> in
                        </span>
                        <span class="badge widget-count rounded-pill fw-medium">
                            <?php echo number_format($movementCount); ?> entries
                        </span>
                    </div>
                </div>

                <div class="card-body p-0">
                    <?php if (!empty($pagedMovements)): ?>
                        <div class="table-responsive">
                            <table class="table widget-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4">When</th>
                                        <th>Type</th>
                                        <th class="text-end">Delta</th>
                                        <th class="text-end">Balance</th>
                                        <th class="text-end">Unit Cost</th>
                                        <th>Actor &amp; Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pagedMovements as $move): ?>
                                        <?php
                                        $typeKey    = strtolower((string) ($move['movement_type'] ?? 'purchase'));
                                        $typeLabel  = $movementLabels[$typeKey] ?? 'Restock';
                                        $delta      = (int) ($move['qty_delta'] ?? 0);
                                        $balance    = (int) ($move['balance_after'] ?? 0);
                                        $unitCost   = isset($move['unit_cost']) && $move['unit_cost'] !== null ? (float) $move['unit_cost'] : null;
                                        $actor      = trim((string) ($move['actor_name'] ?? $move['actor_username'] ?? ''));
                                        $notes      = trim((string) ($move['notes'] ?? ''));
                                        $refType    = trim((string) ($move['reference_type'] ?? ''));
                                        $refId      = (int) ($move['reference_id'] ?? 0);
                                        $createdRaw = (string) ($move['created_at'] ?? '');
                                        $createdTs  = $createdRaw !== '' ? strtotime($createdRaw) : false;

                                        $deltaClass = $delta >= 0 ? 'text-success' : 'text-danger';
                                        $deltaText  = ($delta >= 0 ? '+' : '') . number_format($delta) . ' ' . $unit;
                                        ?>
                                        <tr>
                                            <td class="ps-4 text-nowrap">
                                                <?php if ($createdTs !== false): ?>
                                                    <div class="small fw-medium text-dark tabular-nums"><?php echo date('M j, Y', $createdTs); ?></div>
                                                    <div class="text-muted small tabular-nums"><?php echo date('g:i A', $createdTs); ?></div>
                                                <?php else: ?>
                                                    <span class="text-muted small">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-nowrap">
                                                <span class="badge widget-pill rounded-pill fw-medium">
                                                    <?php echo htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                                <?php if ($refType !== '' && $refId > 0): ?>
                                                    <div class="text-muted small tabular-nums mt-1">
                                                        <?php echo htmlspecialchars($refType . ' #' . $refId, ENT_QUOTES, 'UTF-8'); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end fw-semibold tabular-nums text-nowrap <?php echo $deltaClass; ?>">
                                                <?php echo htmlspecialchars($deltaText, ENT_QUOTES, 'UTF-8'); ?>
                                            </td>
                                            <td class="text-end fw-medium text-dark tabular-nums text-nowrap">
                                                <?php echo number_format($balance); ?> <?php echo htmlspecialchars($unit, ENT_QUOTES, 'UTF-8'); ?>
                                            </td>
                                            <td class="text-end tabular-nums text-nowrap text-muted">
                                                <?php echo $unitCost !== null ? '₱' . number_format($unitCost, 2) : '—'; ?>
                                            </td>
                                            <td>
                                                <div class="small fw-medium text-dark">
                                                    <?php echo htmlspecialchars($actor !== '' ? $actor : 'System', ENT_QUOTES, 'UTF-8'); ?>
                                                </div>
                                                <?php if ($notes !== ''): ?>
                                                    <div class="text-muted small">
                                                        <?php echo htmlspecialchars($notes, ENT_QUOTES, 'UTF-8'); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($logTotalPages > 1): ?>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-4 py-3 border-top bg-white">
                                <div class="small text-muted tabular-nums">
                                    Showing <?php echo number_format($logOffset + 1); ?>–<?php echo number_format(min($movementCount, $logOffset + count($pagedMovements))); ?> of <?php echo number_format($movementCount); ?>
                                </div>
                                <nav aria-label="Movement log pagination">
                                    <ul class="pagination pagination-sm mb-0">
                                        <li class="page-item <?php echo $logPage <= 1 ? 'disabled' : ''; ?>">
                                            <a class="page-link" href="<?php echo htmlspecialchars($buildLogPageUrl(max(1, $logPage - 1)), ENT_QUOTES, 'UTF-8'); ?>">Prev</a>
                                        </li>
                                        <?php for ($p = 1; $p <= $logTotalPages; $p++): ?>
                                            <li class="page-item <?php echo $p === $logPage ? 'active' : ''; ?>">
                                                <a class="page-link tabular-nums" href="<?php echo htmlspecialchars($buildLogPageUrl($p), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $p; ?></a>
                                            </li>
                                        <?php endfor; ?>
                                        <li class="page-item <?php echo $logPage >= $logTotalPages ? 'disabled' : ''; ?>">
                                            <a class="page-link" href="<?php echo htmlspecialchars($buildLogPageUrl(min($logTotalPages, $logPage + 1)), ENT_QUOTES, 'UTF-8'); ?>">Next</a>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center py-4 px-4">
                            <div class="small fw-medium text-dark mb-1">No opening stock or restock entries</div>
                            <p class="text-muted small mb-0">
                                Opening stock and restock movements will appear here.
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
